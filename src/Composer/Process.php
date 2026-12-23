<?php

declare(strict_types=1);

namespace TheFrosty\WpComposer\Composer;

use Composer\Console\Application;
use TheFrosty\WpComposer\WpCommands;
use TheFrosty\WpComposer\WpComposer;
use TheFrosty\WpUtilities\Plugin\HooksTrait;
use TheFrosty\WpUtilities\Plugin\HttpFoundationRequestInterface;
use TheFrosty\WpUtilities\Plugin\HttpFoundationRequestTrait;
use TheFrosty\WpUtilities\Plugin\WpHooksInterface;
use WP_Http;
use function check_ajax_referer;
use function esc_html;
use function is_super_admin;
use function sprintf;
use function wp_is_file_mod_allowed;
use function wp_kses_post;
use function wp_send_json_error;
use function wp_send_json_success;

/**
 * Class Process
 * @package TheFrosty\WpComposer\Composer
 */
class Process implements HttpFoundationRequestInterface, WpHooksInterface
{

    use HttpFoundationRequestTrait, HooksTrait;

    public const string ACTION = 'wp_composer_ui_process';
    public const NONCE = self::class;

    public function addHooks(): void
    {
        $this->addAction('wp_ajax_' . self::ACTION, [$this, 'composerProcess']);
    }

    protected function composerProcess(): void
    {
        check_ajax_referer(self::ACTION, 'nonce');

        if (!is_super_admin() || !wp_is_file_mod_allowed(self::ACTION)) {
            wp_send_json_error('You are not allowed to run Composer.', WP_Http::FORBIDDEN);
        }

        $plugin = new WpCommands(new WpComposer(new Application()));
        $request = $this->getRequest()->request;
        $command = $request->getString('command');
        $args = $request->getString('args');
        $flags = $request->getString('flags');

        /** @var \Symfony\Component\Console\Output\BufferedOutput|null $response */
        $response = match ($command) {
            'install' => $plugin->install($flags),
            'update' => $plugin->update($flags),
            'require' => $plugin->require($args, $flags),
            'remove' => $plugin->remove($args, $flags),
            'search' => $plugin->search($args, $flags),
            'diagnose' => $plugin->diagnose(),
            'version' => $plugin->version(),
            default => null,
        };

        if ($response === null) {
            wp_send_json_error(sprintf('Unknown command: %s', esc_html($command)));
        }

        $data = method_exists($response, 'fetch') ? wp_kses_post($response->fetch()) : null;
        wp_send_json_success($data);
    }
}
