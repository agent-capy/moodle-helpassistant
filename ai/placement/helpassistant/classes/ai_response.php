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
 * Value object returned by ai_client::send().
 *
 * On success: $success === true, $content holds the assistant reply.
 * On failure: $success === false, $errortype is one of ai_error::*, $errormessage gives detail.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_response {
    /** @var bool Whether the call succeeded. */
    public readonly bool $success;

    /** @var string|null Assistant reply text on success; null on failure. */
    public readonly ?string $content;

    /** @var int Input tokens consumed (0 when unavailable). */
    public readonly int $tokensinput;

    /** @var int Output tokens consumed (0 when unavailable). */
    public readonly int $tokensoutput;

    /** @var string|null One of ai_error::* on failure; null on success. */
    public readonly ?string $errortype;

    /** @var string|null Human-readable detail on failure; null on success. */
    public readonly ?string $errormessage;

    /** @var array<string, mixed> Optional non-user-facing diagnostics for admins/debug. */
    public readonly array $diagnostics;

    private function __construct(
        bool $success,
        ?string $content,
        int $tokensinput,
        int $tokensoutput,
        ?string $errortype,
        ?string $errormessage,
        array $diagnostics = []
    ) {
        $this->success = $success;
        $this->content = $content;
        $this->tokensinput = $tokensinput;
        $this->tokensoutput = $tokensoutput;
        $this->errortype = $errortype;
        $this->errormessage = $errormessage;
        $this->diagnostics = $diagnostics;
    }

    /**
     * Create a successful response.
     *
     * @param string $content
     * @param int $tokensinput
     * @param int $tokensoutput
     * @return self
     */
    public static function ok(string $content, int $tokensinput = 0, int $tokensoutput = 0): self {
        return new self(true, $content, $tokensinput, $tokensoutput, null, null, []);
    }

    /**
     * Create a failure response.
     *
     * @param string $errortype  One of ai_error::*.
     * @param string $errormessage
     * @param array<string, mixed> $diagnostics
     * @return self
     */
    public static function fail(string $errortype, string $errormessage, array $diagnostics = []): self {
        return new self(false, null, 0, 0, $errortype, $errormessage, $diagnostics);
    }
}
