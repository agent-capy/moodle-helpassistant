<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace aiplacement_helpassistant;

defined('MOODLE_INTERNAL') || die();

/**
 * Wrapper around Moodle's core AI provider manager for the help assistant placement.
 *
 * Usage:
 *   $client = new ai_client($context, $userid);
 *   $response = $client->send($prompttext);
 *   if ($response->success) { ... $response->content ... }
 *   else { ... $response->errortype ... }
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_client {
    /** @var null|callable Returns a manager instance in tests. */
    private static $managerresolver = null;

    /** @var null|callable Returns available action classes in tests. */
    private static $availableactionsresolver = null;

    /** @var null|callable Returns enabled action classes in tests. */
    private static $enabledactionsresolver = null;

    /** @var \context Moodle context used for the AI action. */
    private \context $context;

    /** @var int Moodle user id on whose behalf the request is made. */
    private int $userid;

    /**
     * Constructor.
     *
     * @param \context $context  Moodle context (course or module context recommended).
     * @param int      $userid   ID of the requesting user.
     */
    public function __construct(\context $context, int $userid) {
        $this->context = $context;
        $this->userid = $userid;
    }

    /**
     * Configure test-only resolvers.
     *
     * @param null|callable $managerresolver
     * @param null|callable $availableactionsresolver
     * @param null|callable $enabledactionsresolver
     * @return void
     */
    public static function set_test_resolvers(
        ?callable $managerresolver = null,
        ?callable $availableactionsresolver = null,
        ?callable $enabledactionsresolver = null
    ): void {
        self::$managerresolver = $managerresolver;
        self::$availableactionsresolver = $availableactionsresolver;
        self::$enabledactionsresolver = $enabledactionsresolver;
    }

    /**
     * Reset test-only resolvers.
     *
     * @return void
     */
    public static function reset_test_resolvers(): void {
        self::set_test_resolvers();
    }

    /**
     * Send a prompt to the configured AI provider and return a normalised response.
     *
    * The method delegates to core_ai\manager and resolves the first enabled text action
    * supported in this Moodle instance. Provider selection is handled by Moodle's
    * AI configuration (admin/ai.php), not by this plugin.
     *
     * @param string $prompttext Full prompt string (question + context already assembled).
     * @return ai_response
     */
    public function send(string $prompttext): ai_response {
        if (trim($prompttext) === '') {
            return ai_response::fail(ai_error::INPUT, 'Prompt text must not be empty.');
        }

        $candidates = action_resolver::get_candidate_action_classes();
        $availableactions = self::$availableactionsresolver
            ? (self::$availableactionsresolver)()
            : action_resolver::get_available_action_classes();

        if (empty($availableactions)) {
            return ai_response::fail(
                ai_error::ACTION_CLASS_MISSING,
                'No compatible AI action class is available in this Moodle installation.',
                [
                    'reason' => ai_error::ACTION_CLASS_MISSING,
                    'candidates' => $candidates,
                    'availableactions' => $availableactions,
                ]
            );
        }

        try {
            /** @var \core_ai\manager $aimanager */
            $aimanager = self::$managerresolver
                ? (self::$managerresolver)()
                : \core\di::get(\core_ai\manager::class);
        } catch (\Throwable $e) {
            return ai_response::fail(
                ai_error::PROVIDER_DI_UNAVAILABLE,
                'AI provider metadata is not available right now. Please try again shortly.',
                [
                    'reason' => ai_error::PROVIDER_DI_UNAVAILABLE,
                    'candidates' => $candidates,
                    'availableactions' => $availableactions,
                    'exception' => get_class($e),
                ]
            );
        }

        try {
            $enabledactions = self::$enabledactionsresolver
                ? (self::$enabledactionsresolver)($aimanager, $availableactions)
                : action_resolver::filter_actions_with_enabled_providers($aimanager, $availableactions);
        } catch (\Throwable $e) {
            return ai_response::fail(
                ai_error::PROVIDER_DI_UNAVAILABLE,
                'AI provider metadata is not available right now. Please try again shortly.',
                [
                    'reason' => ai_error::PROVIDER_DI_UNAVAILABLE,
                    'candidates' => $candidates,
                    'availableactions' => $availableactions,
                    'exception' => get_class($e),
                ]
            );
        }

        if (empty($enabledactions)) {
            return ai_response::fail(
                ai_error::PROVIDER_NOT_CONFIGURED,
                'No enabled AI provider/action is available for this placement. Configure admin/ai.php.',
                [
                    'reason' => ai_error::PROVIDER_NOT_CONFIGURED,
                    'candidates' => $candidates,
                    'availableactions' => $availableactions,
                    'enabledactions' => $enabledactions,
                ]
            );
        }

        $actionclass = $enabledactions[0];

        try {
            $action = new $actionclass(
                contextid: $this->context->id,
                userid: $this->userid,
                prompttext: $prompttext,
            );
            $result = $aimanager->process_action($action);

            return $this->normalise($result);
        } catch (\core_ai\exception\rate_limit_exception $e) {
            return ai_response::fail(ai_error::RATE_LIMIT, $e->getMessage());
        } catch (\core_ai\exception\auth_exception $e) {
            return ai_response::fail(ai_error::AUTH, $e->getMessage());
        } catch (\core_ai\exception\server_exception $e) {
            return ai_response::fail(ai_error::SERVER, $e->getMessage());
        } catch (\core_ai\exception\timeout_exception $e) {
            return ai_response::fail(ai_error::TIMEOUT, $e->getMessage());
        } catch (\Throwable $e) {
            // Catch-all: inspect HTTP status if available, otherwise unknown.
            $errortype = $this->classify_throwable($e);
            return ai_response::fail($errortype, $e->getMessage());
        }
    }

    /**
     * Convert a core_ai action result into our value object.
     *
     * @param object $result
     * @return ai_response
     */
    private function normalise(object $result): ai_response {
        if (!method_exists($result, 'get_success') || !$result->get_success()) {
            $statuscode = method_exists($result, 'get_http_response_code')
                ? (int)($result->get_http_response_code() ?? 0)
                : 0;
            $errormessage = method_exists($result, 'get_error_message')
                ? (string)$result->get_error_message()
                : 'Unknown AI response error.';
            $errortype = ai_error::from_http_status($statuscode);
            return ai_response::fail($errortype, $errormessage);
        }

        $responsedata = [];
        if (method_exists($result, 'get_response_data')) {
            $rawdata = $result->get_response_data();
            if (is_array($rawdata)) {
                $responsedata = $rawdata;
            }
        }

        $content = '';
        if (method_exists($result, 'get_generated_content')) {
            $content = $result->get_generated_content();
        } else if (array_key_exists('generatedcontent', $responsedata)) {
            $content = (string)$responsedata['generatedcontent'];
        } else if (array_key_exists('content', $responsedata)) {
            $content = (string)$responsedata['content'];
        }

        $tokensinput = $this->read_int_from_methods($result, [
            'get_prompt_tokens',
            'get_prompt_token_count',
            'get_input_tokens',
            'get_input_token_count',
        ]);
        if ($tokensinput === 0) {
            $tokensinput = $this->read_int_from_data($responsedata, [
                'prompttokens',
                'prompt_tokens',
                'inputtokens',
                'input_tokens',
            ]);
        }
        if ($tokensinput === 0 && isset($responsedata['usage']) && is_array($responsedata['usage'])) {
            $tokensinput = $this->read_int_from_data($responsedata['usage'], [
                'prompt_tokens',
                'input_tokens',
            ]);
        }

        $tokensoutput = $this->read_int_from_methods($result, [
            'get_completion_tokens',
            'get_completion_token_count',
            'get_output_tokens',
            'get_output_token_count',
        ]);
        if ($tokensoutput === 0) {
            $tokensoutput = $this->read_int_from_data($responsedata, [
                'completiontokens',
                'completion_tokens',
                'outputtokens',
                'output_tokens',
            ]);
        }
        if ($tokensoutput === 0 && isset($responsedata['usage']) && is_array($responsedata['usage'])) {
            $tokensoutput = $this->read_int_from_data($responsedata['usage'], [
                'completion_tokens',
                'output_tokens',
            ]);
        }

        return ai_response::ok($content, $tokensinput, $tokensoutput);
    }

    /**
     * Read the first integer value from a list of accessor methods.
     *
     * @param object $obj
     * @param string[] $methods
     * @return int
     */
    private function read_int_from_methods(object $obj, array $methods): int {
        foreach ($methods as $method) {
            if (method_exists($obj, $method)) {
                return (int)($obj->{$method}() ?? 0);
            }
        }
        return 0;
    }

    /**
     * Read the first integer value from a list of array keys.
     *
     * @param array<string, mixed> $data
     * @param string[] $keys
     * @return int
     */
    private function read_int_from_data(array $data, array $keys): int {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                return (int)($data[$key] ?? 0);
            }
        }
        return 0;
    }

    /**
     * Attempt to derive an ai_error type from a generic exception.
     *
     * Checks for common HTTP status properties/codes embedded in exception messages.
     *
     * @param \Throwable $e
     * @return string One of ai_error::*.
     */
    private function classify_throwable(\Throwable $e): string {
        $message = $e->getMessage();

        // Some Moodle/curl wrappers surface the HTTP code in the message.
        if (preg_match('/\b(4\d{2}|5\d{2})\b/', $message, $matches)) {
            return ai_error::from_http_status((int)$matches[1]);
        }

        if (stripos($message, 'timeout') !== false || stripos($message, 'timed out') !== false) {
            return ai_error::TIMEOUT;
        }

        if (stripos($message, 'unauthorized') !== false || stripos($message, 'forbidden') !== false) {
            return ai_error::AUTH;
        }

        return ai_error::UNKNOWN;
    }

}
