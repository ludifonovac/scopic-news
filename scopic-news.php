<?php
/*
Plugin Name: Scopic News
Plugin URI: 
description: Custom plugin that displays the list of popular News posts using the new custom post type called ‘News’
Version: 1.0
Author: Nikola Dimitrijevic
Author URI: http://github.com/ludifonovac
License: GPL
*/

/* Register news CPT */
function news_cpt() {
   $cpt_labels = array(
      'name'                  => _x( 'News', 'Post Type General Name', 'scopic-news' ),
      'singular_name'         => _x( 'News', 'Post Type Singular Name', 'scopic-news' ),
      'all_items'             => _x( 'All News', 'scopic-news' ),
      'add_new_item'          => _x( 'Add New News', 'scopic-news' ),
      'add_new'               => _x( 'Add New News', 'scopic-news' ),
      'new_item'              => _x( 'New News', 'scopic-news' ),
      'edit_item'             => _x( 'Edit News', 'scopic-news' ),
      'update_item'           => _x( 'Update News', 'scopic-news' ),
      'view_item'             => _x( 'View News', 'scopic-news' ),
      'view_items'            => _x( 'View News', 'scopic-news' ),
      'search_items'          => _x( 'Search News', 'scopic-news' ),
   );
   $cpt_args = array(
      'label'                 => _x( 'News', 'scopic-news' ),
      'description'           => _x( 'News post type', 'scopic-news' ),
      'labels'                => $cpt_labels,
      'supports'              => array( 'title', 'editor', 'thumbnail', 'author' ),
      'hierarchical'          => false,
      'public'                => true,
      'show_ui'               => true,
      'show_in_menu'          => true,
      'menu_position'         => 5,
      'menu_icon'             => 'dashicons-megaphone',
      'show_in_admin_bar'     => true,
      'show_in_nav_menus'     => true,
      'can_export'            => true,
      'has_archive'           => _x( 'all-news', 'Post Type archive slug', 'scopic-news' ),
      'exclude_from_search'   => false,
      'publicly_queryable'    => true,
      'capability_type'       => 'post',
      'rewrite'               => array(
         'slug'         => 'news',
         'with_front'   => false,
      ),
      'taxonomies'            => array('category', 'post_tag'),
   );
   register_post_type( 'scopic-news', $cpt_args );
}
add_action( 'init', 'news_cpt' );


/* Flush rewrite rules on plugin activation */
function plugin_activate() {
   news_cpt();
   flush_rewrite_rules(); 
}
register_activation_hook( __FILE__, 'plugin_activate' );


/* Flush rewrite rules on plugin deactivation */
function plugin_deactivate() {
   flush_rewrite_rules(); 
}
register_deactivation_hook( __FILE__, 'plugin_deactivate' );

/* Adding initial post meta for views on news published */
function news_views_init($id) {
   add_post_meta($id, 'views_count', 0);
}
add_filter('publish_scopic-news', 'news_views_init', 10, 1);

/* Updating post meta for views on news viewed */
function news_views($content) {
   $id = get_the_ID();
   if (get_post_type($id) == 'scopic-news') {
      $views = get_post_meta($id, 'views_count', true);
      if ($views=='') {
         $views = 0;
         add_post_meta($id, 'views_count', $views);
      }
      $views++;
      update_post_meta($id, 'views_count', $views);
      //$content = '<p>Views: '.$views.'</p>'.$content;
   }
   return $content;
}
add_filter('the_content', 'news_views');


/* Shortcode for showing most popular news */
function list_popular ($atts) {
   $atts = shortcode_atts( array(
      'limit' => 5,
   ), $atts, 'scopic-news');
   $limit = esc_attr($atts['limit']);
   $args = array(
      'post_type' => 'scopic-news',
      'post_status' => 'published',
      'posts_per_page' => $limit,
      'meta_key' => 'views_count',
      'orderby' => 'meta_value_num',
      'order' => 'DESC'
    );
    $wp_query = new WP_Query($args);
    while ($wp_query->have_posts()) : $wp_query->the_post();
?>
      <article <?php post_class(); ?> id="post-<?php the_ID(); ?>">
         <div class="post-inner thin">
            <div class="entry-content">
               <?php
               the_title( '<h2 class="entry-title heading-size-1"><a href="' . esc_url( get_permalink() ) . '">', '</a></h2>' );
?>
               <div class="post-meta-wrapper<?php echo esc_attr( $post_meta_wrapper_classes ); ?>">
                  <ul class="post-meta<?php echo esc_attr( $post_meta_classes ); ?>">
                     <li class="post-author meta-wrapper">
                        <span class="meta-icon">
                           <span class="screen-reader-text"><?php _e( 'Post author', 'scopic-news' ); ?></span>
                        </span>
                        <span class="meta-text">
                           <?php
                           printf(
                              /* translators: %s: Author name. */
                              __( 'By %s', 'scopic-news' ),
                              '<a href="' . esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( get_the_author_meta( 'display_name' ) ) . '</a>'
                           );
                           ?>
                        </span>
                     </li>
                     <li class="post-date meta-wrapper">
                        <span class="meta-icon">
                           <span class="screen-reader-text"><?php _e( 'Post date', 'scopic-news' ); ?></span>
                        </span>
                        <span class="meta-text">
                           <a href="<?php the_permalink(); ?>"><?php the_time( get_option( 'date_format' ) ); ?></a>
                        </span>
                     </li>
                     <li class="post-date meta-wrapper">
                        <span class="meta-text">
                           Views: <?php echo get_post_meta(get_the_ID(), 'views_count', true); ?>
                        </span>
                     </li>
                  </ul>
               </div>
               <div>
                  <?php
                  the_excerpt();
                  ?>
               </div>
            </div>
         </div>
      </article>
<?php
    endwhile;
    wp_reset_query();
}
add_shortcode('scopic-news', 'list_popular');