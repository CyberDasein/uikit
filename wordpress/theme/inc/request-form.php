<?php
defined( 'ABSPATH' ) || exit;

function uikit_request_assets() {
    wp_add_inline_script(
        'uikit-landing-0',
        'window.uikitRequest = ' . wp_json_encode( array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ) ) ) . ';',
        'before'
    );
}
add_action( 'wp_enqueue_scripts', 'uikit_request_assets', 20 );

// Получаем свежий nonce перед отправкой, чтобы кэш страницы не делал форму нерабочей.
function uikit_request_token() {
    nocache_headers();
    wp_send_json_success( array( 'nonce' => wp_create_nonce( 'uikit_submit_request' ) ) );
}
add_action( 'wp_ajax_uikit_request_token', 'uikit_request_token' );
add_action( 'wp_ajax_nopriv_uikit_request_token', 'uikit_request_token' );

function uikit_request_post_value( $key ) {
    if ( ! isset( $_POST[ $key ] ) ) {
        return '';
    }
    if ( ! is_string( $_POST[ $key ] ) ) {
        wp_send_json_error( array( 'message' => 'Некорректные данные формы.' ), 400 );
    }
    return trim( wp_unslash( $_POST[ $key ] ) );
}

function uikit_request_length( $value ) {
    return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
}

function uikit_submit_request() {
    nocache_headers();
    if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
        wp_send_json_error( array( 'message' => 'Используйте форму на сайте.' ), 405 );
    }
    $nonce = uikit_request_post_value( 'nonce' );
    if ( ! wp_verify_nonce( $nonce, 'uikit_submit_request' ) ) {
        wp_send_json_error( array( 'message' => 'Не удалось проверить запрос. Повторите отправку.' ), 403 );
    }
    if ( uikit_request_post_value( 'company' ) !== '' ) {
        wp_send_json_error( array( 'message' => 'Не удалось отправить заявку.' ), 400 );
    }

    $raw_name    = uikit_request_post_value( 'name' );
    $raw_contact = uikit_request_post_value( 'contact' );
    $raw_comment = uikit_request_post_value( 'comment' );
    $site        = uikit_request_post_value( 'site' );
    $method      = uikit_request_post_value( 'contact_method' );
    $consent     = uikit_request_post_value( 'consent' );
    $name        = sanitize_text_field( $raw_name );
    $contact     = sanitize_text_field( $raw_contact );
    $comment     = sanitize_textarea_field( $raw_comment );
    $methods     = array( 'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'email' => 'Email' );
    $errors      = array();

    if ( $name === '' || uikit_request_length( $raw_name ) > 100 ) {
        $errors['name'] = 'Укажите имя длиной до 100 символов.';
    }
    if ( ! isset( $methods[ $method ] ) ) {
        $errors['contact'] = 'Выберите способ связи.';
    } elseif ( $contact === '' || uikit_request_length( $raw_contact ) > 254 ) {
        $errors['contact'] = 'Укажите контакт для связи.';
    } elseif ( $method === 'email' && ! is_email( $contact ) ) {
        $errors['contact'] = 'Проверьте адрес электронной почты.';
    } elseif ( $method === 'telegram' && ! preg_match( '/^@?[a-zA-Z0-9_]{5,32}$/D', $contact ) ) {
        $errors['contact'] = 'Укажите ник в Telegram: от 5 до 32 букв, цифр или знаков подчёркивания.';
    } elseif ( $method === 'whatsapp' && ! preg_match( '/^7[0-9]{10}$/D', preg_replace( '/[^0-9]/', '', $contact ) ) ) {
        $errors['contact'] = 'Укажите номер в формате +7 (999) 999-99-99.';
    }
    if ( $site !== '' && ( strlen( $site ) > 2048 || ! filter_var( $site, FILTER_VALIDATE_URL ) || ! in_array( strtolower( (string) wp_parse_url( $site, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true ) ) ) {
        $errors['site'] = 'Укажите ссылку на сайт, начиная с https:// или http://.';
    }
    if ( uikit_request_length( $raw_comment ) > 2000 ) {
        $errors['comment'] = 'Сократите комментарий до 2000 символов.';
    }
    if ( ! in_array( $consent, array( 'on', '1' ), true ) ) {
        $errors['consent'] = 'Подтвердите согласие на обработку данных.';
    }
    if ( $errors ) {
        wp_send_json_error( array( 'message' => reset( $errors ), 'fields' => array_keys( $errors ) ), 422 );
    }

    $recipient = get_option( 'admin_email' );
    if ( ! is_email( $recipient ) ) {
        wp_send_json_error( array( 'message' => 'Не удалось отправить заявку. Свяжитесь с нами через контакты рядом.' ), 503 );
    }
    // Не доверяем присланным HTTP-заголовкам с IP. Временный ключ не содержит контактов посетителя.
    $address  = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
    $rate_key = 'uikit_request_' . substr( hash_hmac( 'sha256', $address, wp_salt( 'nonce' ) ), 0, 32 );
    if ( get_transient( $rate_key ) ) {
        wp_send_json_error( array( 'message' => 'Заявка уже отправлена. Подождите минуту перед повторной отправкой.' ), 429 );
    }
    set_transient( $rate_key, 1, MINUTE_IN_SECONDS );

    $message = implode( "\n", array(
        'Новая заявка на бесплатный аудит сайта',
        '',
        'Имя: ' . $name,
        'Способ связи: ' . $methods[ $method ],
        'Контакт: ' . $contact,
        'Сайт: ' . ( $site !== '' ? esc_url_raw( $site, array( 'http', 'https' ) ) : 'Не указан' ),
        '',
        'Комментарий:',
        $comment !== '' ? $comment : 'Не указан',
        '',
        'Согласие на обработку данных: получено',
        'Дата: ' . current_time( 'mysql' ),
        'Источник: ' . home_url( '/' ),
    ) );
    $headers = array( 'Content-Type: text/plain; charset=UTF-8' );
    if ( $method === 'email' ) {
        $headers[] = 'Reply-To: ' . $contact;
    }
    $sent = wp_mail( $recipient, 'Новая заявка на аудит сайта — UI-KIT', $message, $headers );
    if ( ! $sent ) {
        delete_transient( $rate_key );
        wp_send_json_error( array( 'message' => 'Не удалось отправить заявку. Попробуйте ещё раз или свяжитесь с нами через контакты рядом.' ), 503 );
    }
    wp_send_json_success( array( 'message' => 'Заявка отправлена. Мы свяжемся с вами в ближайшее время.' ) );
}
add_action( 'wp_ajax_uikit_submit_request', 'uikit_submit_request' );
add_action( 'wp_ajax_nopriv_uikit_submit_request', 'uikit_submit_request' );
