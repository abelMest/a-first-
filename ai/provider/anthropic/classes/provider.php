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

use core_ai\form\action_settings_form;
use Psr\Http\Message\RequestInterface;

/**
 * Anthropic (Claude) provider for Moodle's AI subsystem. Only "Generate text" is offered: it is the action the A-FIRST
 * course assistant uses, and keeping the surface small keeps the review small.
 *
 * @package    aiprovider_anthropic
 * @copyright  2026 Africa CDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider extends \core_ai\provider {

    /** @var string API version header required by the Messages API. */
    public const API_VERSION = '2023-06-01';

    #[\Override]
    public static function get_action_list(): array {
        return [\core_ai\aiactions\generate_text::class];
    }

    #[\Override]
    public static function get_action_settings(string $action, array $customdata = []): action_settings_form|bool {
        $actionname = substr($action, (strrpos($action, '\\') + 1));
        if ($actionname !== 'generate_text') {
            return false;
        }
        $customdata += ['actionname' => $actionname, 'action' => $action, 'providername' => 'aiprovider_anthropic'];
        return new form\action_generate_text_form(customdata: $customdata);
    }

    #[\Override]
    public static function get_action_setting_defaults(string $action): array {
        $form = self::get_action_settings($action);
        return $form ? $form->get_defaults() : [];
    }

    #[\Override]
    public function add_authentication_headers(RequestInterface $request): RequestInterface {
        return $request
            ->withAddedHeader('x-api-key', (string)($this->config['apikey'] ?? ''))
            ->withAddedHeader('anthropic-version', self::API_VERSION);
    }

    #[\Override]
    public function is_provider_configured(): bool {
        return !empty($this->config['apikey']);
    }
}
