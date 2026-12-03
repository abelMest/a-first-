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

use core\http_client;
use core_ai\process_base;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * "Generate text" through the Anthropic Messages API.
 *
 * @package    aiprovider_anthropic
 * @copyright  2026 Africa CDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_generate_text extends process_base {

    /** @var string Default endpoint of the Messages API. */
    public const DEFAULT_ENDPOINT = 'https://api.anthropic.com/v1/messages';

    /**
     * The action's settings.
     *
     * @return array
     */
    protected function settings(): array {
        return $this->provider->actionconfig[$this->action::class]['settings'] ?? [];
    }

    /**
     * Build the request. The prompt is one user message; the system instruction goes in "system"; temperature
     * defaults to 0 so that the same question gets the same answer (A-FIRST decision D-27).
     *
     * @return RequestInterface
     */
    public function create_request_object(): RequestInterface {
        $s = $this->settings();
        $body = [
            'model' => $s['model'] ?? 'claude-haiku-5-5',
            'max_tokens' => (int)($s['maxtokens'] ?? 1024),
            'temperature' => isset($s['temperature']) && $s['temperature'] !== '' ? (float)$s['temperature'] : 0.0,
            'messages' => [['role' => 'user', 'content' => (string)$this->action->get_configuration('prompttext')]],
        ];
        if (!empty($s['systeminstruction'])) {
            $body['system'] = (string)$s['systeminstruction'];
        }
        return new Request('POST', $s['endpoint'] ?? self::DEFAULT_ENDPOINT,
            ['Content-Type' => 'application/json'], json_encode($body));
    }

    #[\Override]
    protected function query_ai_api(): array {
        $request = $this->provider->add_authentication_headers($this->create_request_object());
        try {
            $response = \core\di::get(http_client::class)->send($request, [RequestOptions::HTTP_ERRORS => false]);
        } catch (RequestException $e) {
            return ['success' => false, 'errorcode' => $e->getCode(), 'errormessage' => $e->getMessage()];
        }
        return $response->getStatusCode() === 200 ? $this->handle_api_success($response) : $this->handle_api_error($response);
    }

    /**
     * Read a successful Messages API response: the text blocks of "content", the stop reason and token usage.
     *
     * @param ResponseInterface $response
     * @return array
     */
    public function handle_api_success(ResponseInterface $response): array {
        $body = json_decode((string)$response->getBody(), true) ?: [];
        $text = '';
        foreach ($body['content'] ?? [] as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= $block['text'];
            }
        }
        return [
            'success' => true,
            'generatedcontent' => $text,
            'finishreason' => $body['stop_reason'] ?? '',
            'prompttokens' => (int)($body['usage']['input_tokens'] ?? 0),
            'completiontokens' => (int)($body['usage']['output_tokens'] ?? 0),
            'model' => $body['model'] ?? ($this->settings()['model'] ?? ''),
        ];
    }

    /**
     * Read an error response. The API key never appears in what is returned or logged.
     *
     * @param ResponseInterface $response
     * @return array
     */
    public function handle_api_error(ResponseInterface $response): array {
        $status = $response->getStatusCode();
        $body = json_decode((string)$response->getBody(), true);
        $message = $body['error']['message'] ?? $response->getReasonPhrase();
        return ['success' => false, 'errorcode' => $status, 'errormessage' => $message];
    }
}
