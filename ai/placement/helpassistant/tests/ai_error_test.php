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

namespace aiplacement_helpassistant\tests;

defined('MOODLE_INTERNAL') || die();

use aiplacement_helpassistant\ai_error;
use aiplacement_helpassistant\ai_response;

/**
 * Unit tests for ai_error and ai_response.
 *
 * Covers:
 *  - HTTP status code → error type classification (A-2-3)
 *  - ai_response::ok() value object (A-2-2)
 *  - ai_response::fail() value object (A-2-3)
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \aiplacement_helpassistant\ai_error
 * @covers     \aiplacement_helpassistant\ai_response
 */
class ai_error_test extends \advanced_testcase {

    // -----------------------------------------------------------------------
    // ai_error::from_http_status
    // -----------------------------------------------------------------------

    /**
     * @dataProvider http_status_provider
     */
    public function test_from_http_status(int $status, string $expected): void {
        $this->assertSame($expected, ai_error::from_http_status($status));
    }

    public static function http_status_provider(): array {
        return [
            '401 unauthorized'    => [401, ai_error::AUTH],
            '403 forbidden'       => [403, ai_error::AUTH],
            '429 rate limit'      => [429, ai_error::RATE_LIMIT],
            '500 server error'    => [500, ai_error::SERVER],
            '502 bad gateway'     => [502, ai_error::SERVER],
            '503 unavailable'     => [503, ai_error::SERVER],
            '400 bad request'     => [400, ai_error::UNKNOWN],
            '422 unprocessable'   => [422, ai_error::UNKNOWN],
            '200 ok (unexpected)' => [200, ai_error::UNKNOWN],
        ];
    }

    // -----------------------------------------------------------------------
    // ai_response::ok
    // -----------------------------------------------------------------------

    public function test_ok_response_success_flag(): void {
        $r = ai_response::ok('Hello', 10, 20);
        $this->assertTrue($r->success);
    }

    public function test_ok_response_content(): void {
        $r = ai_response::ok('Hello world', 10, 20);
        $this->assertSame('Hello world', $r->content);
    }

    public function test_ok_response_token_counts(): void {
        $r = ai_response::ok('text', 100, 50);
        $this->assertSame(100, $r->tokensinput);
        $this->assertSame(50,  $r->tokensoutput);
    }

    public function test_ok_response_has_no_error(): void {
        $r = ai_response::ok('text');
        $this->assertNull($r->errortype);
        $this->assertNull($r->errormessage);
    }

    public function test_ok_response_default_tokens_zero(): void {
        $r = ai_response::ok('text');
        $this->assertSame(0, $r->tokensinput);
        $this->assertSame(0, $r->tokensoutput);
    }

    // -----------------------------------------------------------------------
    // ai_response::fail — one test per error type (A-2-3: timeout/429/5xx/auth)
    // -----------------------------------------------------------------------

    /**
     * @dataProvider fail_error_type_provider
     */
    public function test_fail_response_error_type(string $errortype): void {
        $r = ai_response::fail($errortype, 'detail');
        $this->assertFalse($r->success);
        $this->assertSame($errortype, $r->errortype);
        $this->assertSame('detail',   $r->errormessage);
        $this->assertNull($r->content);
    }

    public static function fail_error_type_provider(): array {
        return [
            ai_error::AUTH       => [ai_error::AUTH],
            ai_error::RATE_LIMIT => [ai_error::RATE_LIMIT],
            ai_error::SERVER     => [ai_error::SERVER],
            ai_error::TIMEOUT    => [ai_error::TIMEOUT],
            ai_error::INPUT      => [ai_error::INPUT],
            ai_error::POLICY_REQUIRED => [ai_error::POLICY_REQUIRED],
            ai_error::ACTION_CLASS_MISSING   => [ai_error::ACTION_CLASS_MISSING],
            ai_error::PROVIDER_NOT_CONFIGURED => [ai_error::PROVIDER_NOT_CONFIGURED],
            ai_error::PROVIDER_DI_UNAVAILABLE => [ai_error::PROVIDER_DI_UNAVAILABLE],
            ai_error::UNKNOWN    => [ai_error::UNKNOWN],
        ];
    }

    public function test_fail_response_zero_tokens(): void {
        $r = ai_response::fail(ai_error::TIMEOUT, 'timed out');
        $this->assertSame(0, $r->tokensinput);
        $this->assertSame(0, $r->tokensoutput);
    }

    public function test_fail_response_default_diagnostics_empty(): void {
        $r = ai_response::fail(ai_error::UNKNOWN, 'detail');
        $this->assertSame([], $r->diagnostics);
    }

    public function test_fail_response_diagnostics_payload(): void {
        $r = ai_response::fail(ai_error::PROVIDER_NOT_CONFIGURED, 'detail', [
            'reason' => ai_error::PROVIDER_NOT_CONFIGURED,
            'availableactions' => ['\\core_ai\\aiactions\\generate_text'],
        ]);

        $this->assertArrayHasKey('reason', $r->diagnostics);
        $this->assertSame(ai_error::PROVIDER_NOT_CONFIGURED, $r->diagnostics['reason']);
    }
}
