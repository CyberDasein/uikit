<?php
namespace UIKit\Landing;

defined( 'ABSPATH' ) || exit;

function uikit_landing_email() {
	if ( defined( 'UIKIT_LANDING_EMAIL' ) && is_email( UIKIT_LANDING_EMAIL ) ) {
		return UIKIT_LANDING_EMAIL;
	}
	return 'hello@ui-kit.ru';
}

function uikit_landing_post_value( $key ) {
	if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
		return '';
	}
	return trim( wp_unslash( $_POST[ $key ] ) );
}

function uikit_landing_error( $message, $status, $code = 'invalid' ) {
	wp_send_json_error( array( 'message' => $message, 'code' => $code ), $status );
}

function uikit_landing_require_post() {
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		uikit_landing_error( 'Отправьте заявку через форму на странице.', 405 );
	}
}

// Request a fresh token on submit so full-page caches can serve this page safely.
function uikit_landing_new_ticket() {
	uikit_landing_require_post();
	$ticket = wp_generate_uuid4();
	wp_send_json_success( array(
		'ticket' => $ticket,
		'nonce'  => wp_create_nonce( 'uikit_landing_' . $ticket ),
	) );
}
add_action( 'wp_ajax_uikit_landing_ticket', __NAMESPACE__ . '\uikit_landing_new_ticket' );
add_action( 'wp_ajax_nopriv_uikit_landing_ticket', __NAMESPACE__ . '\uikit_landing_new_ticket' );

function uikit_landing_clear_ticket( $ticket ) {
	if ( wp_is_uuid( $ticket, 4 ) ) {
		delete_option( 'uikit_landing_ticket_' . $ticket );
	}
}
add_action( 'uikit_landing_expire_ticket', __NAMESPACE__ . '\uikit_landing_clear_ticket' );

function uikit_landing_send_lead() {
	uikit_landing_require_post();
	$ticket = uikit_landing_post_value( 'ticket' );
	$nonce  = uikit_landing_post_value( 'nonce' );
	if ( ! wp_is_uuid( $ticket, 4 ) || ! wp_verify_nonce( $nonce, 'uikit_landing_' . $ticket ) ) {
		uikit_landing_error( 'Срок действия формы истёк. Нажмите кнопку ещё раз.', 403, 'token' );
	}
	if ( '' !== uikit_landing_post_value( 'company_url' ) ) {
		uikit_landing_error( 'Не удалось обработать заявку. Напишите нам в Telegram или на почту.', 422 );
	}

	$contact = sanitize_text_field( uikit_landing_post_value( 'contact' ) );
	$brief   = sanitize_textarea_field( str_replace( array( "\r\n", "\r" ), "\n", uikit_landing_post_value( 'brief' ) ) );
	if ( ! preg_match( '/\A.{1,140}\z/u', $contact ) ) {
		uikit_landing_error( 'Укажите телефон, Telegram или почту, до 140 символов.', 422 );
	}
	if ( ! preg_match( '/\A.{0,1500}\z/us', $brief ) ) {
		uikit_landing_error( 'Сократите описание проекта до 1500 символов.', 422 );
	}
	if ( '1' !== uikit_landing_post_value( 'consent' ) ) {
		uikit_landing_error( 'Для отправки подтвердите согласие на обработку персональных данных.', 422 );
	}

	// Reserve the ticket before calling the mail transport. A retry of the same
	// submission can recover a lost response without sending a second message.
	$key = 'uikit_landing_ticket_' . $ticket;
	if ( ! add_option( $key, 'pending', '', false ) ) {
		if ( 'sent' === get_option( $key ) ) {
			wp_send_json_success();
		}
		uikit_landing_error( 'Заявка обрабатывается. Подождите несколько секунд и повторите попытку.', 409, 'pending' );
	}
	wp_schedule_single_event( time() + 2 * DAY_IN_SECONDS, 'uikit_landing_expire_ticket', array( $ticket ) );

	$lines = array(
		'Услуга: лендинг под ключ за ' . uikit_landing_amount( UIKIT_LANDING_PRICE ) . ' ₽',
		'Контакт: ' . $contact,
		'',
		'О проекте:',
		'' !== $brief ? $brief : 'Без комментария.',
		'',
		'Согласие на обработку персональных данных получено через форму.',
	);
	try {
		$accepted = wp_mail( uikit_landing_email(), 'Заявка на лендинг — UI KIT', implode( "\n", $lines ), array( 'Content-Type: text/plain; charset=UTF-8' ) );
	} catch ( \Throwable $error ) {
		$accepted = false;
	}
	if ( ! $accepted ) {
		delete_option( $key );
		uikit_landing_error( 'Почтовый сервис не принял заявку. Попробуйте ещё раз или напишите нам напрямую.', 503, 'mail' );
	}

	update_option( $key, 'sent', false );
	wp_send_json_success();
}
add_action( 'wp_ajax_uikit_landing_send', __NAMESPACE__ . '\uikit_landing_send_lead' );
add_action( 'wp_ajax_nopriv_uikit_landing_send', __NAMESPACE__ . '\uikit_landing_send_lead' );
