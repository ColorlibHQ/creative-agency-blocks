<?php
/** Appearance > Starter Sites. */
defined( 'ABSPATH' ) || exit;

function creative_agency_starter_screen_url( $key = '' ) {
	$url = admin_url( 'themes.php?page=creative-agency-starter-sites' );
	return $key ? add_query_arg( 'starter', $key, $url ) : $url;
}

function creative_agency_starter_admin_assets( $hook ) {
	if ( 'appearance_page_creative-agency-starter-sites' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'creative-agency-setup', get_parent_theme_file_uri( 'assets/starter-admin.css' ), array(), CREATIVE_AGENCY_VERSION );
	wp_enqueue_script( 'creative-agency-setup', get_parent_theme_file_uri( 'assets/starter-admin.js' ), array( 'media-editor' ), CREATIVE_AGENCY_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'creative_agency_starter_admin_assets' );

function creative_agency_starter_shortcut( $links ) {
	if ( creative_agency_can_build() ) {
		$links[] = '<a href="' . esc_url( creative_agency_starter_screen_url() ) . '">' . esc_html__( 'Starter Sites', 'creative-agency' ) . '</a>';
	}
	return $links;
}
add_filter( 'theme_action_links_' . get_template(), 'creative_agency_starter_shortcut' );

function creative_agency_starter_welcome() {
	$screen = get_current_screen();
	if ( ! $screen || 'themes' !== $screen->id || ! creative_agency_can_build() || get_option( CREATIVE_AGENCY_STARTER_OPTION ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p><a href="' . esc_url( creative_agency_starter_screen_url() ) . '">' .
		esc_html__( 'Explore starter sites and preview your design', 'creative-agency' ) . '</a></p></div>';
}
add_action( 'admin_notices', 'creative_agency_starter_welcome' );

function creative_agency_starter_check_access() {
	if ( ! creative_agency_can_build() ) {
		wp_die( esc_html__( 'You cannot change this site’s design.', 'creative-agency' ), 403 );
	}
}

function creative_agency_starter_post() {
	creative_agency_starter_check_access();
	check_admin_referer( 'creative_agency_starter' );
	$input = wp_unslash( $_POST );
	$key   = sanitize_key( creative_agency_starter_field( $input, 'starter' ) );
	$mode  = creative_agency_starter_field( $input, 'mode' );
	$sites = creative_agency_get_starter_sites();
	if ( 'undo' === $mode ) {
		$result = creative_agency_undo_starter_site( creative_agency_starter_field( $input, 'record' ) );
	} elseif ( isset( $sites[ $key ] ) && in_array( $mode, array( 'preview', 'apply' ), true ) ) {
		$brand = array();
		foreach ( array( 'title', 'headline', 'summary', 'layout', 'cta', 'url', 'colors', 'type', 'item0', 'item1', 'item2', 'detail0', 'detail1', 'detail2' ) as $field ) {
			$brand[ $field ] = creative_agency_starter_field( $input, $field );
		}
		$brand['logo'] = absint( creative_agency_starter_field( $input, 'logo' ) );
		if ( $brand['logo'] && ( ! wp_attachment_is_image( $brand['logo'] ) || ! current_user_can( 'edit_post', $brand['logo'] ) ) ) {
			wp_die( esc_html__( 'Choose a permitted logo.', 'creative-agency' ), 403 );
		}
		$brand['include_samples'] = ! empty( $input['samples'] );
		if ( 'preview' === $mode ) {
			creative_agency_preview_starter_screen( $sites[ $key ], $brand, creative_agency_starter_field( $input, 'view' ) );
			exit;
		}
		if ( empty( $input['confirm'] ) ) {
			wp_die( esc_html__( 'Confirm the design change before applying.', 'creative-agency' ), 400 );
		}
		$request = creative_agency_starter_field( $input, 'request' );
		if ( ! wp_is_uuid( $request ) ) {
			wp_die( esc_html__( 'Reload the starter and try again.', 'creative-agency' ), 400 );
		}
		$result = creative_agency_apply_starter_site( $key, $brand, $request );
	} else {
		wp_die( esc_html__( 'Choose a starter to continue.', 'creative-agency' ), 400 );
	}
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ), '', array( 'back_link' => true ) );
	}
	wp_safe_redirect( add_query_arg( 'result', $mode, creative_agency_starter_screen_url() ) );
	exit;
}
add_action( 'admin_post_creative_agency_starter', 'creative_agency_starter_post' );

function creative_agency_preview_starter_screen( $site, $brand, $view ) {
	$draft = creative_agency_prepare_starter_choices( $site, $brand );
	if ( is_wp_error( $draft ) ) {
		wp_die( esc_html( $draft->get_error_message() ) );
	}
	$site   = $draft['site'];
	$header = creative_agency_starter_preview_menu( creative_agency_starter_section( $site, 'header' ), creative_agency_starter_menu_items( $site, array() ) );
	$markup = $header . ( $draft['pages'][ $view ] ?? $draft['pages']['home'] ) . creative_agency_starter_section( $site, 'footer' );
	add_filter( 'pre_option_' . CREATIVE_AGENCY_STARTER_OPTION, static function () use ( $site ) {
		return array( 'slug' => $site['key'], 'items' => $site['items'], 'preview' => true );
	} );
	// admin-post uses admin hooks, while the isolated document prints the front-end head.
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_admin_bar_header' );
	creative_agency_starter_assets();
	nocache_headers();
	creative_agency_render_starter_preview_document( array(
		'personalized' => true,
		'brand'        => $brand + array( 'tagline' => get_option( 'blogdescription' ) ),
		'markup'       => creative_agency_starter_resolve( $markup, $site, array() ),
		'variation'    => creative_agency_starter_variation( $site ),
		'title'        => $site['title'],
		'action'       => array( 'label' => $site['cta'], 'url' => $site['url'] ),
	) );
}

function creative_agency_render_starter_screen() {
	creative_agency_starter_check_access();
	$sites = creative_agency_get_starter_sites();
	$key   = sanitize_key( creative_agency_starter_field( wp_unslash( $_GET ), 'starter' ) );
	echo '<div class="wrap cl-setup"><h1>' . esc_html__( 'Starter Sites', 'creative-agency' ) . '</h1>';
	if ( 'undo' === creative_agency_starter_field( wp_unslash( $_GET ), 'result' ) ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Your previous design and homepage have been restored.', 'creative-agency' ) . '</p></div>';
	}
	if ( isset( $sites[ $key ] ) ) {
		creative_agency_starter_form( $sites[ $key ] );
		echo '</div>';
		return;
	}
	$active = get_option( CREATIVE_AGENCY_STARTER_OPTION );
	$record = get_option( CREATIVE_AGENCY_STARTER_UNDO_OPTION );
	if ( ! empty( $active['pages'] ) ) {
		echo '<section class="cl-box"><h2>' . esc_html__( 'Finish your website', 'creative-agency' ) . '</h2><p>' .
			esc_html__( 'Edit your copy and replace photos in each page. Review the navigation and test the main action before sharing.', 'creative-agency' ) . '</p>';
		foreach ( $active['pages'] as $id ) {
			if ( get_edit_post_link( $id ) ) {
				echo '<a class="button" href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a> ';
			}
		}
		echo '<a class="button" href="' . esc_url( admin_url( 'site-editor.php' ) ) . '">' . esc_html__( 'Edit design', 'creative-agency' ) . '</a> ';
		echo '<a class="button button-primary" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'View website', 'creative-agency' ) . '</a>';
		if ( ! empty( $record['id'] ) ) {
			$undo = creative_agency_starter_can_undo();
			if ( is_wp_error( $undo ) ) {
				echo '<p>' . esc_html( $undo->get_error_message() ) . '</p>';
			} else {
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'creative_agency_starter' ); ?>
					<input type="hidden" name="action" value="creative_agency_starter">
					<input type="hidden" name="record" value="<?php echo esc_attr( $record['id'] ); ?>">
					<p><?php esc_html_e( 'Undo restores your previous design and homepage. New pages and samples move to Trash or drafts.', 'creative-agency' ); ?></p>
					<button class="button" name="mode" value="undo"><?php esc_html_e( 'Undo last setup', 'creative-agency' ); ?></button>
				</form>
				<?php
			}
		}
		echo '</section>';
	}
	?>
	<p><?php esc_html_e( 'Choose a starting point. Customize the text, photos and design in WordPress.', 'creative-agency' ); ?></p>
	<div class="cl-grid">
	<?php foreach ( $sites as $site ) : ?>
		<article class="cl-box">
			<img src="<?php echo esc_url( get_parent_theme_file_uri( 'assets/images/' . $site['photos'][0][0] ) ); ?>" alt="">
			<h2><?php echo esc_html( $site['title'] ); ?></h2>
			<p><?php echo esc_html( $site['summary'] ); ?></p>
			<a class="button" href="<?php echo esc_url( creative_agency_starter_screen_url( $site['key'] ) ); ?>"><?php esc_html_e( 'Personalize and preview', 'creative-agency' ); ?></a>
		</article>
	<?php endforeach; ?>
	</div></div>
	<?php
}

function creative_agency_starter_input( $label, $name, $value, $type = 'text' ) {
	echo '<label>' . esc_html( $label ) . '<input class="widefat" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"></label>';
}

function creative_agency_starter_form( $site ) {
	$labels = creative_agency_starter_labels();
	?>
	<p><a href="<?php echo esc_url( creative_agency_starter_screen_url() ); ?>"><?php esc_html_e( 'All starter sites', 'creative-agency' ); ?></a></p>
	<div class="cl-editor">
	<form class="cl-box" id="cl-options" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<?php wp_nonce_field( 'creative_agency_starter' ); ?>
		<input type="hidden" name="action" value="creative_agency_starter">
		<input type="hidden" name="starter" value="<?php echo esc_attr( $site['key'] ); ?>">
		<input type="hidden" name="request" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
		<h2><?php echo esc_html( $site['title'] ); ?></h2>
		<label><?php esc_html_e( 'Layout', 'creative-agency' ); ?>
			<select class="widefat" name="layout">
				<option value="full"><?php esc_html_e( 'Full website', 'creative-agency' ); ?></option>
				<option value="one"><?php esc_html_e( 'One page', 'creative-agency' ); ?></option>
			</select>
		</label>
		<?php creative_agency_starter_input( __( 'Site title', 'creative-agency' ), 'title', get_option( 'blogname' ) ); ?>
		<input type="hidden" name="logo" value="0">
		<button class="button" id="cl-logo" type="button" hidden><?php esc_html_e( 'Choose logo', 'creative-agency' ); ?></button>
		<?php creative_agency_starter_input( __( 'Headline', 'creative-agency' ), 'headline', $site['headline'] ); ?>
		<label><?php esc_html_e( 'Introduction', 'creative-agency' ); ?><textarea class="widefat" rows="3" name="summary"><?php echo esc_textarea( $site['summary'] ); ?></textarea></label>
		<details><summary><?php echo esc_html( $labels['catalog'] ); ?></summary>
		<?php foreach ( $site['items'] as $i => $item ) : ?>
			<?php creative_agency_starter_input( $labels['item'] . ' ' . ( $i + 1 ), 'item' . $i, $item[0] ); ?>
			<?php creative_agency_starter_input( __( 'Details', 'creative-agency' ), 'detail' . $i, $item[1] ); ?>
		<?php endforeach; ?>
		</details>
		<details><summary><?php esc_html_e( 'Design and main action', 'creative-agency' ); ?></summary>
		<?php foreach ( array( 'colors' => __( 'Palette', 'creative-agency' ), 'type' => __( 'Typography', 'creative-agency' ) ) as $part => $title ) : ?>
			<label><?php echo esc_html( $title ); ?><select class="widefat" name="<?php echo esc_attr( $part ); ?>">
				<?php foreach ( creative_agency_starter_styles( $part ) as $value => $name ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $site[ $part ], $value ); ?>><?php echo esc_html( $name ); ?></option>
				<?php endforeach; ?>
			</select></label>
		<?php endforeach; ?>
		<?php creative_agency_starter_input( __( 'Button label', 'creative-agency' ), 'cta', $site['cta'] ); ?>
		<?php creative_agency_starter_input( __( 'External action URL (optional)', 'creative-agency' ), 'url', '', 'url' ); ?>
		</details>
		<?php do_action( 'creative_agency_starter_sample_field' ); ?>
		<label><?php esc_html_e( 'Preview page', 'creative-agency' ); ?><select name="view" class="widefat">
			<option value="home"><?php esc_html_e( 'Home', 'creative-agency' ); ?></option>
			<?php foreach ( $site['pages'] as $role => $page ) : ?>
				<option value="<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $page['title'] ); ?></option>
			<?php endforeach; ?>
		</select></label>
		<button class="button" type="submit" name="mode" value="preview" formtarget="cl-preview"><?php esc_html_e( 'Refresh preview', 'creative-agency' ); ?></button>
		<label><input type="checkbox" name="confirm" value="1"> <?php esc_html_e( 'Publish new pages and apply the site title, logo, front page, navigation, header, footer and global styles. Existing pages stay available. Only the latest setup can be undone.', 'creative-agency' ); ?></label>
		<button class="button button-primary" type="submit" name="mode" value="apply"><?php esc_html_e( 'Apply starter', 'creative-agency' ); ?></button>
	</form>
	<iframe name="cl-preview" title="<?php esc_attr_e( 'Starter preview', 'creative-agency' ); ?>"></iframe>
	</div>
	<?php
}
