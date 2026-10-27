<?php get_header(); ?>
<main id="main-content" class="section">
  <div class="container">
    <?php while ( have_posts() ) : the_post(); ?>
      <h1><?php the_title(); ?></h1>
      <?php the_content(); ?>
      <?php wp_link_pages(); ?>
    <?php endwhile; ?>
  </div>
</main>
<?php get_footer(); ?>
