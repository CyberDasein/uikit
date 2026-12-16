<?php
namespace UIKit\Landing;

defined( 'ABSPATH' ) || exit;

$privacy_url   = get_privacy_policy_url() ?: home_url( '/политика-конфиденциальности/' );
$contact_email = uikit_landing_email();
$price         = uikit_landing_amount( UIKIT_LANDING_PRICE );
$counter_id    = defined( 'UIKIT_LANDING_METRIKA_ID' ) ? absint( UIKIT_LANDING_METRIKA_ID ) : 0;
?>
<!doctype html>
<html class="uikl-document" <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>">
  <?php if ( false === has_action( 'wp_head', '_block_template_viewport_meta_tag' ) ) : ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php endif; ?>
  <meta name="theme-color" content="#ffffff">
  <?php if ( ! current_theme_supports( 'title-tag' ) && false === has_action( 'wp_head', '_block_template_render_title_tag' ) ) : ?>
    <title><?php echo esc_html( wp_get_document_title() ); ?></title>
  <?php endif; ?>
  <?php if ( ! has_site_icon() ) : ?>
    <link rel="icon" href="<?php echo esc_url( uikit_landing_asset_url( 'mark.svg' ) ); ?>" type="image/svg+xml">
  <?php endif; ?>
  <link rel="preload" href="<?php echo esc_url( uikit_landing_asset_url( 'unbounded-cyrillic.woff2' ) ); ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?php echo esc_url( uikit_landing_asset_url( 'manrope-cyrillic.woff2' ) ); ?>" as="font" type="font/woff2" crossorigin>
  <?php wp_head(); ?>
</head>
<body <?php body_class( 'uikl-page' ); ?>>
<?php wp_body_open(); ?>
<div id="uikl-site">
  <a class="skip" href="#main">К содержанию</a>
  <div class="mast">
    <header class="shell header">
      <a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="UI KIT — главная"><img src="<?php echo esc_url( uikit_landing_asset_url( 'logo.svg' ) ); ?>" alt="UI KIT" width="153" height="38"></a>
      <nav class="top-nav" id="page-nav" aria-label="Разделы страницы">
        <?php echo str_replace( 'href="/', 'href="' . esc_url( home_url( '/' ) ), file_get_contents( __DIR__ . '/../navigation.html' ) ); ?>
      </nav>
      <a class="btn primary header-cta" href="#request">Оставить заявку</a>
      <button class="menu-toggle" type="button" aria-controls="page-nav" aria-expanded="false" aria-label="Открыть меню"><span></span><span></span></button>
    </header>
  </div>
  <main id="main">
    <div class="intro">
      <section class="hero shell" aria-labelledby="hero-title">
        <nav class="breadcrumb" aria-label="Хлебные крошки"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Главная</a><span aria-hidden="true">/</span><span aria-current="page">Создание лендингов</span></nav>
        <div class="hero-layout">
          <div class="hero-copy">
            <div class="term"><span class="calendar" aria-hidden="true"></span>За 5 рабочих дней</div>
            <h1 id="hero-title">Лендинг<br>под ключ</h1>
            <p class="hero-desc">Создадим сайт с нуля и запустим на вашем домене. В&nbsp;стоимость входят дизайн, тексты и форма заявок.</p>
            <div class="offer-price" aria-label="Стоимость лендинга">
              <strong><?php echo esc_html( $price ); ?> ₽</strong>
              <?php if ( UIKIT_LANDING_REGULAR_PRICE > UIKIT_LANDING_PRICE ) : ?>
                <del aria-label="Обычная цена"><?php echo esc_html( uikit_landing_amount( UIKIT_LANDING_REGULAR_PRICE ) ); ?> ₽</del>
              <?php endif; ?>
            </div>
            <div class="hero-actions"><a class="btn primary" href="#request">Обсудить лендинг</a><a class="btn secondary" href="#examples">Посмотреть примеры</a></div>
          </div>
          <div class="hero-art" aria-hidden="true"><picture><source media="(max-width: 599px)" srcset="<?php echo esc_url( uikit_landing_asset_url( 'hero-small.webp' ) ); ?>"><img src="<?php echo esc_url( uikit_landing_asset_url( 'hero.webp' ) ); ?>" alt="" width="1200" height="1000" fetchpriority="high"></picture></div>
        </div>
      </section>
    </div>

    <section id="examples" class="examples block">
      <div class="shell">
        <div class="section-heading"><div><p class="eyebrow">Дизайн-концепции</p><h2>Примеры лендингов</h2></div><p class="section-intro">Откройте макет, чтобы рассмотреть <br class="wide-break">дизайн и структуру страницы.</p></div>
        <div class="projects-grid">
          <a class="project" href="<?php echo esc_url( uikit_landing_asset_url( 'garden-full.webp' ) ); ?>?v=3" data-description="Бюро показывает проекты садов, знакомит с архитектором и рассказывает, как ухаживает за участком после посадки.">
            <div class="project-mat garden">
              <div class="browser-card">
                <div class="chrome" aria-hidden="true"><i></i><i></i><i></i></div>
                <img src="<?php echo esc_url( uikit_landing_asset_url( 'garden-card.webp' ) ); ?>?v=3" alt="Сады бюро «Дикое поле», услуги ландшафтного архитектора и форма записи на встречу" width="900" height="675" loading="lazy">
              </div>
            </div>
            <div class="project-footer"><div><span>Ландшафтный дизайн</span><h3>Дикое поле</h3></div><span class="expand" aria-hidden="true"></span></div>
          </a>
          <a class="project" href="<?php echo esc_url( uikit_landing_asset_url( 'auto-full.webp' ) ); ?>?v=3" data-description="На примере одного автомобиля студия показывает, какие работы выполнил мастер, сколько времени они заняли и во сколько обошлись.">
            <div class="project-mat auto">
              <div class="browser-card">
                <div class="chrome" aria-hidden="true"><i></i><i></i><i></i></div>
                <img src="<?php echo esc_url( uikit_landing_asset_url( 'auto-card.webp' ) ); ?>?v=3" alt="Сайт студии «Грань» с ценами на детейлинг и примером защиты кузова" width="900" height="675" loading="lazy">
              </div>
            </div>
            <div class="project-footer"><div><span>Детейлинг</span><h3>Грань</h3></div><span class="expand" aria-hidden="true"></span></div>
          </a>
          <a class="project" href="<?php echo esc_url( uikit_landing_asset_url( 'salon-full.webp' ) ); ?>?v=3" data-description="После знакомства со студией и мастерами можно подобрать подарочный сертификат или выбрать время для визита.">
            <div class="project-mat salon">
              <div class="browser-card">
                <div class="chrome" aria-hidden="true"><i></i><i></i><i></i></div>
                <img src="<?php echo esc_url( uikit_landing_asset_url( 'salon-card.webp' ) ); ?>?v=3" alt="Салон «Мягкий свет», прайс, портреты мастеров и выбор времени визита" width="900" height="675" loading="lazy">
              </div>
            </div>
            <div class="project-footer"><div><span>Салон красоты</span><h3>Мягкий свет</h3></div><span class="expand" aria-hidden="true"></span></div>
          </a>
          <a class="project" href="<?php echo esc_url( uikit_landing_asset_url( 'bakery-full.webp' ) ); ?>?v=3" data-description="Расписание подсказывает, когда заглянуть за свежим хлебом, а на примере завтрака на двоих показана стоимость доставки.">
            <div class="project-mat bakery">
              <div class="browser-card">
                <div class="chrome" aria-hidden="true"><i></i><i></i><i></i></div>
                <img src="<?php echo esc_url( uikit_landing_asset_url( 'bakery-card.webp' ) ); ?>?v=3" alt="Витрина пекарни «Сдоба», расписание выпечки и пример заказа с доставкой" width="900" height="675" loading="lazy">
              </div>
            </div>
            <div class="project-footer"><div><span>Пекарня</span><h3>Сдоба</h3></div><span class="expand" aria-hidden="true"></span></div>
          </a>
          <a class="project" href="<?php echo esc_url( uikit_landing_asset_url( 'interior-full.webp' ) ); ?>?v=3" data-description="Посетитель видит комнаты одной квартиры, сроки и бюджет ремонта, а затем может рассчитать стоимость работ для своего жилья.">
            <div class="project-mat interior">
              <div class="browser-card">
                <div class="chrome" aria-hidden="true"><i></i><i></i><i></i></div>
                <img src="<?php echo esc_url( uikit_landing_asset_url( 'interior-card.webp' ) ); ?>?v=3" alt="Готовая квартира, этапы ремонта и расчёт стоимости на сайте «Ровный метр»" width="900" height="675" loading="lazy">
              </div>
            </div>
            <div class="project-footer"><div><span>Ремонт квартир</span><h3>Ровный метр</h3></div><span class="expand" aria-hidden="true"></span></div>
          </a>
          <a class="project" href="<?php echo esc_url( uikit_landing_asset_url( 'dental-full.webp' ) ); ?>?v=3" data-description="Запись доступна прямо на первом экране. Ниже клиника знакомит с врачами и объясняет, как пройдёт первый визит.">
            <div class="project-mat dental">
              <div class="browser-card">
                <div class="chrome" aria-hidden="true"><i></i><i></i><i></i></div>
                <img src="<?php echo esc_url( uikit_landing_asset_url( 'dental-card.webp' ) ); ?>?v=3" alt="Семейная стоматология «Мята Дент», карточки врачей и запись на приём" width="900" height="675" loading="lazy">
              </div>
            </div>
            <div class="project-footer"><div><span>Стоматология</span><h3>Мята Дент</h3></div><span class="expand" aria-hidden="true"></span></div>
          </a>
        </div>
      </div>
    </section>
    <section id="scope" class="scope block">
      <div class="shell scope-grid">
        <div class="scope-intro"><h2>Что входит <br>в <?php echo esc_html( $price ); ?> ₽</h2><p>Одна страница для одной задачи — получить заявку, записать клиента или представить услугу.</p><p class="scope-note">Домен и хостинг оплачиваются отдельно. Состав работ согласуем до начала разработки.</p></div>
        <ul class="deliverables">
          <li><span class="check" aria-hidden="true"></span><div><h3>Структура и тексты</h3><p>Разберёмся в вашей услуге. Выстроим блоки страницы и объясним клиенту, почему стоит обратиться к вам.</p></div></li>
          <li><span class="check" aria-hidden="true"></span><div><h3>Дизайн для компьютера и телефона</h3><p>Предложим визуальную концепцию и адаптируем страницу под оба экрана.</p></div></li>
          <li><span class="check" aria-hidden="true"></span><div><h3>Форма заявок и мессенджеры</h3><p>Подключим форму и кнопки связи. Перед запуском отправим тестовую заявку и проверим, что она дошла.</p></div></li>
          <li><span class="check" aria-hidden="true"></span><div><h3>Публикация и доступы</h3><p>Разместим сайт на вашем домене. Передадим доступ к WordPress и покажем, как менять тексты, фото и цены.</p></div></li>
        </ul>
      </div>
    </section>
    <section id="steps" class="steps block">
      <div class="shell">
        <div class="section-heading"><h2>От идеи до запуска</h2><p class="section-intro">Пять рабочих дней после согласования задачи и получения материалов.</p></div>
        <ol class="timeline">
          <li><span class="day">День 1</span><h3>Разбираемся в задаче</h3><p>Обсуждаем услугу, аудиторию и дату запуска. Предлагаем структуру страницы.</p></li>
          <li><span class="day">Дни 2–3</span><h3>Собираем макет</h3><p>Готовим тексты и дизайн. Показываем, как будет выглядеть лендинг, и вносим согласованные правки.</p></li>
          <li><span class="day">Дни 4–5</span><h3>Запускаем сайт</h3><p>Верстаем, проверяем мобильную версию и форму. Публикуем страницу и передаём доступы.</p></li>
        </ol>
      </div>
    </section>
    <section id="questions" class="questions block">
      <div class="shell faq-layout">
        <h2>Вопросы <br>и ответы</h2>
        <div class="answers">
          <details><summary>Что нужно от меня для начала?</summary><p>Достаточно рассказать, чем вы занимаетесь, кому продаёте и к какой дате нужен сайт. Если есть цены, примеры работ и фотографии, пришлите их — по ним мы подготовим тексты и структуру.</p></details>
          <details><summary>Можно начать, если у меня ещё нет сайта и домена?</summary><p>Да. Поможем подобрать свободный домен и хостинг. Их можно оформить на вас, чтобы у вас сохранился полный доступ к сайту.</p></details>
          <details><summary>Смогу ли я менять сайт самостоятельно?</summary><p>Да. У сайта будет панель WordPress. При передаче покажем, как обновить цену, заменить фотографию или исправить текст.</p></details>
          <details><summary>Можно ли вести на лендинг рекламу из Директа?</summary><p>Да. Перед запуском рекламы согласуем, какое действие считать заявкой, и обсудим настройку цели в Яндекс Метрике. Настройка рекламной кампании обсуждается отдельно.</p></details>
          <details><summary>Нужно ли заранее готовить тексты?</summary><p>Мы напишем тексты по вашему рассказу. Для начала расскажите, кому вы помогаете, сколько стоит услуга и о чём чаще всего спрашивают клиенты. Если есть примеры работ или отзывы, пришлите их вместе с описанием.</p></details>
          <details><summary>Что оплачивается отдельно?</summary><p>Домен и хостинг вы оплачиваете напрямую провайдеру. Если они у вас уже есть, проверим, подойдут ли они для лендинга. Стоимость дополнительных работ согласуем до старта.</p></details>
          <details><summary>У меня уже есть сайт. Когда нужен лендинг, а когда редизайн?</summary><p>Для запуска отдельной услуги или акции подойдёт лендинг. Например, клиника может вести рекламу на страницу записи на имплантацию. Если посетителям трудно найти цены или записаться на приём на всём сайте, лучше начать с редизайна.</p></details>
        </div>
      </div>
    </section>
    <section id="request" class="request-section shell">
      <div class="contact-panel">
        <div class="contact-copy"><p class="eyebrow light">Лендинг под ключ · <?php echo esc_html( $price ); ?> ₽</p><h2>Обсудим<br>ваш лендинг?</h2><p>Расскажите, чем занимаетесь и к какой дате нужен сайт. Предложим структуру и согласуем дату запуска.</p>
          <div class="direct"><span>Можно написать напрямую</span><a href="https://t.me/AlexUiKit" target="_blank" rel="noopener noreferrer">Telegram</a><a href="<?php echo esc_url( 'mailto:' . $contact_email ); ?>"><?php echo esc_html( $contact_email ); ?></a></div>
        </div>
        <div class="form-card">
          <form id="lead-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php', 'relative' ) ); ?>" data-counter="<?php echo esc_attr( $counter_id ); ?>" hidden>
            <input type="hidden" name="action" value="uikit_landing_send">
            <div class="form-trap" aria-hidden="true">
              <label for="company-url">Адрес сайта для проверки</label>
              <input id="company-url" type="text" name="company_url" autocomplete="off" tabindex="-1">
            </div>
            <label for="contact">Как с вами связаться?</label>
            <input id="contact" name="contact" placeholder="Телефон, Telegram или почта" type="text" maxlength="140" required>
            <div class="field-caption"><label for="brief">Немного о проекте</label><span>Необязательно</span></div>
            <textarea id="brief" name="brief" rows="3" maxlength="1500" placeholder="Например, делаем кухни на заказ. Нужен сайт с ценами и примерами работ."></textarea>
            <div class="consent"><input id="agree" type="checkbox" name="consent" value="1" required><div><label for="agree">Даю согласие на обработку персональных данных.</label> <a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer">Политика конфиденциальности</a></div></div>
            <p class="form-error" id="lead-error" role="alert" hidden></p>
            <button class="btn primary submit" type="submit">Оставить заявку</button>
          </form>
          <div id="lead-result" class="form-result" hidden tabindex="-1" role="status" aria-labelledby="lead-result-title">
            <span class="check" aria-hidden="true"></span>
            <h3 id="lead-result-title">Заявка отправлена</h3>
            <p>Спасибо! Свяжемся с вами по указанному контакту, чтобы обсудить задачу и дату запуска.</p>
            <button id="new-lead" class="text-button" type="button">Оставить ещё одну заявку</button>
          </div>
          <noscript><p>Для связи со студией напишите на <a href="<?php echo esc_url( 'mailto:' . $contact_email ); ?>"><?php echo esc_html( $contact_email ); ?></a>.</p></noscript>
        </div>
      </div>
    </section>
  </main>
  <footer class="footer shell"><a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="UI KIT — главная"><img src="<?php echo esc_url( uikit_landing_asset_url( 'logo.svg' ) ); ?>" alt="UI KIT" width="153" height="38"></a><span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> UI KIT</span><a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer">Политика конфиденциальности</a></footer>
  <dialog id="project-dialog" aria-labelledby="dialog-title">
    <div class="dialog-bar">
      <div><p class="eyebrow">Дизайн-концепция</p><h3 id="dialog-title"></h3></div>
      <button class="zoom" type="button" aria-label="Увеличить макет" aria-controls="dialog-image"></button>
      <button class="close" type="button" aria-label="Закрыть макет">×</button>
    </div>
    <div class="dialog-image" tabindex="0" role="region" aria-labelledby="dialog-title"><img id="dialog-image" alt=""></div>
    <div class="dialog-foot"><p id="dialog-description"></p><a class="btn primary" href="#request">Обсудить лендинг</a></div>
  </dialog>
</div>
<?php wp_footer(); ?>
</body>
</html>
