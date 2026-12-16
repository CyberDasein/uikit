<?php
defined( 'ABSPATH' ) || exit;

// Стоимость и сроки совпадают с предложением на первом экране лендинга.
function uikit_service_metadata() {
    return array(
        'title'       => 'Создание лендинга под ключ за 15 999 ₽ | UI-KIT',
        'description' => 'Создадим лендинг под ключ за 5 рабочих дней. В цену 15 999 ₽ входят структура, тексты, дизайн, мобильная версия, форма заявок и запуск на вашем домене.',
        'image'       => apply_filters( 'uikit_service_image_url', get_theme_file_uri( '/assets/landing-pod-klyuch/hero.webp' ) ),
    );
}

function uikit_service_schema( $url, $meta, $provider ) {
    return array(
        '@type'            => 'Service',
        '@id'              => $url . '#service',
        'name'             => 'Создание лендинга под ключ',
        'description'      => $meta['description'],
        'image'            => $meta['image'],
        'url'              => $url,
        'mainEntityOfPage' => array( '@id' => $url ),
        'provider'         => $provider,
        'offers'           => array(
            '@type'         => 'Offer',
            'url'           => $url,
            'price'         => '15999',
            'priceCurrency' => 'RUB',
        ),
    );
}

add_action( 'wp', static function () {
    if ( ! uikit_is_service_page() ) {
        return;
    }
    $id   = get_queried_object_id();
    $url  = get_permalink( $id );
    $meta = uikit_service_metadata();
    $provider = array( '@type' => 'Organization', 'name' => 'UI-KIT', 'url' => home_url( '/' ) );

    if ( defined( 'WPSEO_VERSION' ) ) {
        // Заполненные в редакторе поля Yoast имеют приоритет.
        foreach ( array( 'title' => 'title', 'metadesc' => 'description' ) as $key => $field ) {
            if ( ! get_post_meta( $id, '_yoast_wpseo_' . $key, true ) ) {
                add_filter( 'wpseo_' . $key, static function () use ( $meta, $field ) {
                    return $meta[ $field ];
                }, 20 );
            }
        }
        add_filter( 'wpseo_opengraph_type', static function () { return 'website'; } );
        add_filter( 'wpseo_schema_graph', static function ( $graph ) use ( $url, $meta, $provider ) {
            foreach ( $graph as $idx => $node ) {
                if ( isset( $node['@id'] ) && $node['@id'] === $url ) {
                    $graph[ $idx ]['mainEntity'] = array( '@id' => $url . '#service' );
                }
                if ( isset( $node['@type'], $node['publisher']['@id'] ) && 'WebSite' === $node['@type'] ) {
                    $provider = array( '@id' => $node['publisher']['@id'] );
                }
            }
            $graph[] = uikit_service_schema( $url, $meta, $provider );
            return $graph;
        } );
        return;
    }
    if ( defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
        return;
    }

    // В обычном WordPress canonical уже выводит ядро.
    add_filter( 'pre_get_document_title', static function () use ( $meta ) { return $meta['title']; } );
    add_action( 'wp_head', static function () use ( $url, $meta, $provider ) {
        $schema = array( '@context' => 'https://schema.org' ) + uikit_service_schema( $url, $meta, $provider );
        ?>
        <meta name="description" content="<?php echo esc_attr( $meta['description'] ); ?>">
        <meta property="og:type" content="website">
        <meta property="og:title" content="<?php echo esc_attr( $meta['title'] ); ?>">
        <meta property="og:description" content="<?php echo esc_attr( $meta['description'] ); ?>">
        <meta property="og:image" content="<?php echo esc_url( $meta['image'] ); ?>">
        <meta property="og:url" content="<?php echo esc_url( $url ); ?>">
        <script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
        <?php
    } );
} );
