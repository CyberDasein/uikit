<?php
defined( 'ABSPATH' ) || exit;

// Подключается после загрузки темы. В полной сборке страница уже зарегистрирована.
return static function ( $assets ) {
    if ( ! function_exists( 'uikit_landing_assets' ) || function_exists( 'uikit_service_page_link' ) ) {
        return;
    }
    $dir = dirname( __DIR__ ) . '/';
    foreach ( array( 'landing.php', 'inc/service-page.php', 'inc/request-handler.php', 'assets/index.js', 'assets/service.css', 'assets/menu.css' ) as $file ) {
        if ( ! is_readable( $dir . $file ) ) {
            return;
        }
    }
    add_filter( 'uikit_service_image_url', static function () use ( $assets ) {
        return $assets . 'hero.webp';
    } );
    require_once $dir . 'inc/service-page.php';

    // Токен, AJAX-адрес и отправка аудита остаются у установленной формы.
    // Для лендинга вызываем обработчик из текущей сборки до старого обработчика аудита.
    $submit = static function () use ( $dir ) {
        if ( isset( $_POST['request_type'] ) && 'landing' === $_POST['request_type'] ) {
            if ( ! function_exists( 'UiKit\\Request\\submit' ) ) {
                require_once $dir . 'inc/request-handler.php';
            }
            \UiKit\Request\submit();
        }
    };
    add_action( 'wp_ajax_uikit_submit_request', $submit, 5 );
    add_action( 'wp_ajax_nopriv_uikit_submit_request', $submit, 5 );

    add_action( 'wp_enqueue_scripts', static function () use ( $assets, $dir ) {
        if ( ! uikit_service_page_url() && ! uikit_is_service_page() ) {
            return;
        }
        wp_enqueue_style( 'uikit-service-menu', $assets . 'menu.css', array( 'uikit-landing-0' ), filemtime( $dir . 'assets/menu.css' ) );
        if ( ! uikit_is_service_page() ) {
            return;
        }
        wp_enqueue_style( 'uikit-service', $assets . 'service.css', array( 'uikit-landing-0' ), filemtime( $dir . 'assets/service.css' ) );
        // В этом бандле уже есть общая форма. Сохраняем её настройки и не запускаем два скрипта.
        add_filter( 'script_loader_src', static function ( $src, $handle ) use ( $assets, $dir ) {
            return 'uikit-landing-0' === $handle
                ? add_query_arg( 'ver', filemtime( $dir . 'assets/index.js' ), $assets . 'index.js' )
                : $src;
        }, 10, 2 );
        if ( defined( 'UIKIT_LANDING_METRIKA_ID' ) ) {
            wp_add_inline_script( 'uikit-landing-0', 'window.uikitRequest.landingCounter = ' . absint( UIKIT_LANDING_METRIKA_ID ) . ';', 'before' );
        }
    }, 30 );

    // В старой теме обе навигации заданы в HTML, без wp_nav_menu.
    add_action( 'wp_footer', static function () {
        $url = uikit_service_page_url();
        if ( ! $url ) {
            return;
        }
        $navigation = uikit_is_service_page() ? uikit_service_navigation() : '';
        ?>
        <script>
        (() => {
          const url = <?php echo wp_json_encode( esc_url_raw( $url ), JSON_HEX_TAG ); ?>;
          const navigation = <?php echo wp_json_encode( $navigation, JSON_HEX_TAG ); ?>;
          document.querySelectorAll('#header-nav, .footer__nav').forEach(menu => {
            if (navigation) {
              if (!menu.querySelector('a[href="#questions"]')) menu.innerHTML = navigation;
              return;
            }
            menu.querySelector('a[href$="#examples"]')?.remove();
            let link = Array.from(menu.querySelectorAll('a')).find(a => a.href === url);
            if (!link) {
              link = document.createElement('a');
              link.href = url;
              link.textContent = 'Лендинг под ключ';
              menu.append(link);
            }
          });
          if (navigation) document.querySelector('.header .btn[href$="#request"]')?.setAttribute('href', '#request');
        })();
        </script>
        <?php
    }, 5 );
};
