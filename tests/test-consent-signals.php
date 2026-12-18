<?php
/**
 * Consent signals (Google Consent Mode v2, Microsoft Clarity and Matomo).
 *
 * @package Lookit_Cookie_Consent
 */

class Test_Lookit_Cookie_Consent_Signals extends WP_UnitTestCase {

	public function tear_down() {
		delete_option( 'lookit_cc_options' );
		parent::tear_down();
	}

	private function render_head_script() {
		ob_start();
		lookit_cc_consent_default_script();
		return ob_get_clean();
	}

	public function test_signals_are_on_by_default() {
		$opts = lookit_cc_get_options();
		$this->assertSame( 1, $opts['send_google_consent'] );
		$this->assertSame( 1, $opts['send_clarity_consent'] );
		$this->assertSame( '', $opts['clarity_source'] );
		$this->assertSame( 1, $opts['send_matomo_consent'] );
	}

	public function test_default_script_runs_early_in_head() {
		$this->assertSame( 1, has_action( 'wp_head', 'lookit_cc_consent_default_script' ) );
	}

	public function test_default_script_prints_denied_default_and_clarity_call() {
		$html = $this->render_head_script();
		$this->assertStringContainsString( 'id="lookit-cc-consent-default"', $html );
		$this->assertStringContainsString( "'consent', 'default'", $html );
		$this->assertStringContainsString( "'consentv2'", $html );
		$this->assertStringContainsString( 'wait_for_update', $html );
	}

	public function test_no_script_when_all_signals_disabled() {
		update_option(
			'lookit_cc_options',
			array(
				'send_google_consent'  => 0,
				'send_clarity_consent' => 0,
				'send_matomo_consent'  => 0,
			)
		);
		$this->assertSame( '', $this->render_head_script() );
	}

	public function test_no_script_when_popup_disabled() {
		update_option( 'lookit_cc_options', array( 'enabled' => 0 ) );
		$this->assertSame( '', $this->render_head_script() );
	}

	public function test_config_reflects_settings() {
		update_option(
			'lookit_cc_options',
			array(
				'send_google_consent'  => 0,
				'send_clarity_consent' => 1,
				'clarity_source'       => 'abc-123',
			)
		);
		$html = $this->render_head_script();
		$this->assertStringContainsString( '"gcm":false', $html );
		$this->assertStringContainsString( '"clarity":true', $html );
		$this->assertStringContainsString( '"source":"abc-123"', $html );
	}

	public function test_sanitize_signal_checkboxes() {
		$on  = lookit_cc_sanitize(
			array(
				'send_google_consent'  => '1',
				'send_clarity_consent' => '1',
			)
		);
		$off = lookit_cc_sanitize( array( 'signals_form' => '1' ) );
		$this->assertSame( 1, $on['send_google_consent'] );
		$this->assertSame( 1, $on['send_clarity_consent'] );
		$this->assertSame( 0, $off['send_google_consent'] );
		$this->assertSame( 0, $off['send_clarity_consent'] );
	}

	public function test_resaving_older_settings_keeps_signals_on() {
		// Settings saved by v3.2.x have no signal keys. Re-saving them outside the
		// settings form (e.g. the autoload migration) must not switch signals off.
		$clean = lookit_cc_sanitize(
			array(
				'enabled'         => 1,
				'cookie_duration' => 365,
			)
		);
		$this->assertSame( 1, $clean['send_google_consent'] );
		$this->assertSame( 1, $clean['send_clarity_consent'] );
		$this->assertSame( 1, $clean['send_matomo_consent'] );
		$this->assertArrayNotHasKey( 'signals_form', $clean );
	}

	public function test_autoload_migration_keeps_signals_on() {
		// Old settings, still autoloaded, saved before the sanitize callback existed.
		delete_option( 'lookit_cc_options' );
		add_option( 'lookit_cc_options', array( 'enabled' => 1 ), '', true );

		// Same order as the plugin's admin_init: register the setting, then migrate.
		register_setting(
			'lookit_cc_settings',
			'lookit_cc_options',
			array(
				'sanitize_callback' => 'lookit_cc_sanitize',
				'autoload'          => false,
			)
		);
		lookit_cc_maybe_disable_autoload();
		$opts = get_option( 'lookit_cc_options' );
		unregister_setting( 'lookit_cc_settings', 'lookit_cc_options' );

		$this->assertSame( 1, $opts['send_google_consent'] );
		$this->assertSame( 1, $opts['send_clarity_consent'] );
		$this->assertSame( 1, $opts['send_matomo_consent'] );
	}

	public function test_default_script_requires_matomo_cookie_consent() {
		$html = $this->render_head_script();
		$this->assertStringContainsString( '"matomo":true', $html );
		$this->assertStringContainsString( "'requireCookieConsent'", $html );
		$this->assertStringContainsString( "'rememberCookieConsentGiven'", $html );
		$this->assertStringContainsString( "'forgetCookieConsentGiven'", $html );
	}

	public function test_matomo_only_still_prints_script() {
		update_option(
			'lookit_cc_options',
			array(
				'send_google_consent'  => 0,
				'send_clarity_consent' => 0,
				'send_matomo_consent'  => 1,
				'cookie_duration'      => 30,
			)
		);
		$html = $this->render_head_script();
		$this->assertStringContainsString( '"matomo":true', $html );
		$this->assertStringContainsString( '"matomoHours":720', $html );
	}

	public function test_sanitize_matomo_checkbox() {
		$on  = lookit_cc_sanitize( array( 'send_matomo_consent' => '1' ) );
		$off = lookit_cc_sanitize( array( 'signals_form' => '1' ) );
		$this->assertSame( 1, $on['send_matomo_consent'] );
		$this->assertSame( 0, $off['send_matomo_consent'] );
	}

	public function test_popup_saves_choice_before_recording_and_retries() {
		ob_start();
		lookit_cc_output();
		$html = ob_get_clean();
		$this->assertStringContainsString( "PENDING_KEY = 'lookit_cc_pending'", $html );
		$this->assertStringContainsString( 'retryPendingRecord()', $html );
		$this->assertLessThan(
			strpos( $html, 'sendRecord(accepted, preferences, 0)' ),
			strpos( $html, "setCookie(COOKIE_NAME, accepted ? 'accepted' : 'rejected', DURATION)" )
		);
	}

	public function test_sanitize_clarity_source_strips_unsafe_characters() {
		$result = lookit_cc_sanitize( array( 'clarity_source' => 'abc_1-2 "!<em>' ) );
		$this->assertSame( 'abc_1-2', $result['clarity_source'] );
		// sanitize_text_field() drops script blocks together with their contents.
		$this->assertSame( '', lookit_cc_sanitize_clarity_source( '<script>abc_1-2</script>' ) );
		$this->assertSame( 64, strlen( lookit_cc_sanitize_clarity_source( str_repeat( 'a', 100 ) ) ) );
	}

	public function test_wp_rocket_rucss_keeps_inline_styles() {
		$this->assertSame( 10, has_filter( 'rocket_rucss_inline_atts_exclusions', 'lookit_cc_rucss_keep_inline_styles' ) );
		$result = apply_filters( 'rocket_rucss_inline_atts_exclusions', array( 'other' ) );
		$this->assertContains( 'other', $result );
		$this->assertContains( 'lookit-cc-critical', $result );
		$this->assertContains( 'lookit-cc-styles', $result );
	}

	public function test_settings_page_shows_consent_signals_section() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		ob_start();
		lookit_cc_settings_page();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'name="lookit_cc_options[send_google_consent]"', $html );
		$this->assertStringContainsString( 'name="lookit_cc_options[send_clarity_consent]"', $html );
		$this->assertStringContainsString( 'name="lookit_cc_options[clarity_source]"', $html );
		$this->assertStringContainsString( 'name="lookit_cc_options[send_matomo_consent]"', $html );
	}
}
