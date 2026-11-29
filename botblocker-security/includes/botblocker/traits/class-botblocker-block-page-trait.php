<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

trait BotBlockerBlockPageTrait {

	public function render_block_page() {
		if ( $this->should_show_block_page === true ) {
			// FRONTEND block carries the admin's Block Response Code
			// (header_error_code). WP::handle_404 reset the status to 200 after
			// the code was queued at plugins_loaded; re-assert the configured
			// code here so the response is correct on every SAPI (under FastCGI
			// a stale `Status:` header would otherwise pin the status).
			$this->set_denied_headers();
			require_once BOTBLOCKER_DIR . 'public/class-botblocker-captcha-renderer.php';
			$title_string              = ' · ' . $this->ip . ' ' . gmdate( 'd.m.Y H:i:s', $this->time );
			$this->template_data_block = array(
				'extra_data'  => $this->ip,
				'h1_title'    => BotBlockerCaptchaRenderer::t( 'Please enable JavaScript and reload the page' ),
				'block_title' => BotBlockerCaptchaRenderer::t( 'BotBlocker security plugin' ) . $title_string,
				'block_data'  => $this->block_data,
			);
			$this->prepare_block_js_data();
			$this->load_block_template();
			$this->process_die();
		}
	}

	private function prepare_block_js_data(): void {
		require_once BOTBLOCKER_DIR . 'public/class-botblocker-captcha-renderer.php';
		$reason_view         = (int) $this->settings->secure_mode === self::SECURE_MODE_FRONTEND && BBCS_BLOCK_REASON_VIEW;
		$this->block_js_data = array(
			'waitSeconds'      => (int) $this->block_wait_seconds,
			'isPermanent'      => $this->block_is_permanent,
			'accessBlocked'    => BotBlockerCaptchaRenderer::t( 'Access has been blocked' ),
			'unlockMessage'    => BotBlockerCaptchaRenderer::t( 'Unlocks in %s' ),
			'unlockDay'        => BotBlockerCaptchaRenderer::t( 'Unlocks in %d day' ),
			'unlockDays'       => BotBlockerCaptchaRenderer::t( 'Unlocks in %d days' ),
			'unlockWeek'       => BotBlockerCaptchaRenderer::t( 'Unlocks in %d week' ),
			'unlockWeeks'      => BotBlockerCaptchaRenderer::t( 'Unlocks in %d weeks' ),
			'permanentMessage' => BotBlockerCaptchaRenderer::t( 'This block does not expire.' ),
			'reasonView'       => $reason_view,
			'reasonText'       => $reason_view ? $this->block_data : '',
		);
	}

	private function create_block_inline_assets(): array {
		return array(
			'styles'           => array(
				BotBlockerSecurityPageAssets::read( $this->dirs['public'], 'css/template.css' ),
			),
			'scripts'          => array(
				'var bbcsBlockData = ' . BotBlockerSecurityPageAssets::json( $this->block_js_data ) . ';',
				BotBlockerSecurityPageAssets::read( $this->dirs['public'], 'js/block.js' ),
			),
			'external_scripts' => array(),
		);
	}

	private function load_block_template(): void {
		$template_path = BOTBLOCKER_DIR . 'public/templates/block-page.php';
		if ( file_exists( $template_path ) ) {
			$data                  = $this->template_data_block;
			$data['inline_assets'] = $this->create_block_inline_assets();
			include $template_path;
		}
	}
}
