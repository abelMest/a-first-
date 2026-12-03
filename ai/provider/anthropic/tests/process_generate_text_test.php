<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace aiprovider_anthropic;

use GuzzleHttp\Psr7\Response;

/**
 * Tests for the Anthropic provider, with the HTTP client mocked (no key, no network).
 *
 * @package    aiprovider_anthropic
 * @copyright  2026 Africa CDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \aiprovider_anthropic\process_generate_text
 * @covers     \aiprovider_anthropic\provider
 */
final class process_generate_text_test extends \advanced_testcase {

    /** @var string A fake key: never a real one in tests. */
    private const KEY = 'sk-ant-api03-test-only';

    /** @var provider */
    private provider $provider;

    /** @var \core_ai\aiactions\generate_text */
    private \core_ai\aiactions\generate_text $action;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->provider = \core\di::get(\core_ai\manager::class)->create_provider_instance(
            classname: '\aiprovider_anthropic\provider',
            name: 'test',
            config: ['apikey' => self::KEY],
            actionconfig: [\core_ai\aiactions\generate_text::class => ['settings' => [
                'model' => 'claude-haiku-5-5', 'maxtokens' => 512, 'temperature' => 0,
                'systeminstruction' => 'Answer only from the passages.',
            ]]],
        );
        $this->action = new \core_ai\aiactions\generate_text(contextid: 1, userid: 2, prompttext: 'What is data literacy?');
    }

    public function test_request_follows_the_messages_api(): void {
        $request = (new process_generate_text($this->provider, $this->action))->create_request_object();
        $request = $this->provider->add_authentication_headers($request);
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame(process_generate_text::DEFAULT_ENDPOINT, (string)$request->getUri());
        $this->assertSame(self::KEY, $request->getHeaderLine('x-api-key'));
        $this->assertSame(provider::API_VERSION, $request->getHeaderLine('anthropic-version'));
        $body = json_decode((string)$request->getBody(), true);
        $this->assertSame('claude-haiku-5-5', $body['model']);
        $this->assertSame(512, $body['max_tokens']);
        $this->assertSame(0.0, (float)$body['temperature']);
        $this->assertSame('Answer only from the passages.', $body['system']);
        $this->assertSame([['role' => 'user', 'content' => 'What is data literacy?']], $body['messages']);
        $this->assertArrayNotHasKey('user', $body, 'no user identifier is sent');
    }

    public function test_successful_answer(): void {
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'text', 'text' => 'Data literacy is the ability to read data. [1]']],
            'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 1850, 'output_tokens' => 42],
        ])));
        $response = (new process_generate_text($this->provider, $this->action))->process();
        $this->assertTrue($response->get_success());
        $this->assertSame('Data literacy is the ability to read data. [1]', $response->get_response_data()['generatedcontent']);
        $this->assertEquals(1850, $response->get_response_data()['prompttokens']);
        $this->assertEquals(42, $response->get_response_data()['completiontokens']);
    }

    public function test_error_does_not_leak_the_key(): void {
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new Response(401, ['Content-Type' => 'application/json'], json_encode([
            'type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key'],
        ])));
        $response = (new process_generate_text($this->provider, $this->action))->process();
        $this->assertFalse($response->get_success());
        $this->assertEquals(401, $response->get_errorcode());
        $this->assertSame('invalid x-api-key', $response->get_errormessage());
        $this->assertStringNotContainsString(self::KEY, $response->get_errormessage());
    }

    public function test_configured_only_with_a_key(): void {
        $this->assertTrue($this->provider->is_provider_configured());
        $empty = \core\di::get(\core_ai\manager::class)->create_provider_instance(
            classname: '\aiprovider_anthropic\provider', name: 'nokey', config: []);
        $this->assertFalse($empty->is_provider_configured());
        $this->assertSame([\core_ai\aiactions\generate_text::class], provider::get_action_list());
    }
}
