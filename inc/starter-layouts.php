<?php
/** Build editable core blocks for previews, pages and template parts. */
defined( 'ABSPATH' ) || exit;

function creative_agency_get_starter_sites() {
	$sites  = creative_agency_starter_briefs();
	$labels = creative_agency_starter_labels();
	foreach ( $sites as $key => &$site ) {
		$base = 'creative-agency/collection-' . $key . '-';
		$site['home']   = $base . 'home';
		$site['header'] = $base . 'header';
		$site['footer'] = $base . 'footer';
		foreach ( array( 'catalog', 'story', 'contact' ) as $role ) {
			$site['pages'][ $role ] = array( 'title' => $labels[ $role ], 'pattern' => $base . $role );
		}
	}
	return $sites;
}

function creative_agency_starter_group( $class, $inside, $anchor = '', $wide = false ) {
	$attrs = array( 'className' => $class, 'layout' => array( 'type' => 'default' ) );
	if ( $wide ) {
		$attrs['align'] = 'full';
	}
	if ( $anchor ) {
		$attrs['anchor'] = $anchor;
	}
	return '<!-- wp:group ' . serialize_block_attributes( $attrs ) . ' --><div class="wp-block-group ' .
		( $wide ? 'alignfull ' : '' ) . esc_attr( $class ) . '"' . ( $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) .
		'>' . $inside . '</div><!-- /wp:group -->';
}

function creative_agency_starter_text( $value, $level = 0, $class = '' ) {
	$tag   = $level ? 'h' . $level : 'p';
	$block = $level ? 'heading' : 'paragraph';
	$attrs = array();
	if ( $level && 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	$classes = trim( ( $level ? 'wp-block-heading ' : '' ) . $class );
	$text = str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $value ) );
	return '<!-- wp:' . $block . ( $attrs ? ' ' . serialize_block_attributes( $attrs ) : '' ) . ' --><' . $tag .
		( $classes ? ' class="' . esc_attr( $classes ) . '"' : '' ) . '>' . $text . '</' . $tag . '><!-- /wp:' . $block . ' -->';
}

function creative_agency_starter_image( $photo ) {
	$url = get_parent_theme_file_uri( 'assets/images/' . $photo[0] );
	return '<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} --><figure class="wp-block-image size-large"><img src="' .
		esc_url( $url ) . '" alt="' . esc_attr( $photo[1] ) . '"/></figure><!-- /wp:image -->';
}

function creative_agency_starter_link( $label, $target ) {
	return '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' .
		esc_url( $target ) . '">' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $label ) ) .
		'</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
}

function creative_agency_starter_section( $site, $role ) {
	$labels = creative_agency_starter_labels();
	$photos = $site['photos'];
	$class  = 'cl-site cl-' . $site['design'] . ' cl-' . $role . ' cl-site-' . $site['key'];
	$button = creative_agency_starter_link( $site['cta'], '#cl-action' );
	$label  = creative_agency_starter_text( $site['title'], 0, 'cl-label' );
	$front  = ! empty( $site['one_page'] );
	$level  = $front ? 2 : 1;

	if ( 'header' === $role || 'footer' === $role ) {
		$name = '<!-- wp:site-logo {"width":52,"shouldSyncIcon":false} /--><!-- wp:site-title {"level":0} /-->';
		$bar  = creative_agency_starter_group( 'cl-brand', $name );
		if ( 'header' === $role ) {
			$bar .= '<!-- wp:navigation {"overlayMenu":"mobile"} /-->' . $button;
		} else {
			$bar .= creative_agency_starter_text( $site['headline'] ) . creative_agency_starter_link( $labels['catalog'], '#cl-catalog' );
		}
		return creative_agency_starter_group( $class, $bar, '', true );
	}

	if ( 'home' === $role ) {
		$copy = $label . creative_agency_starter_text( $site['headline'], 1 ) . creative_agency_starter_text( $site['summary'] ) . $button;
		$hero = creative_agency_starter_group( 'cl-hero', creative_agency_starter_group( 'cl-copy', $copy ) . creative_agency_starter_image( $photos[0] ) );
		if ( ! $front ) {
			$intro = creative_agency_starter_text( $labels['catalog'], 2 ) . creative_agency_starter_cards( $site, 3 ) .
				creative_agency_starter_link( $labels['catalog'], '#cl-catalog' );
			$story = creative_agency_starter_group( 'cl-feature', creative_agency_starter_image( $photos[4] ) .
				creative_agency_starter_group( 'cl-copy', creative_agency_starter_text( $site['heading'], 2 ) .
					creative_agency_starter_text( $site['body'] ) . creative_agency_starter_link( $labels['story'], '#cl-story' ) ) );
			$cards = creative_agency_starter_group( 'cl-panel', $intro );
			$hero .= in_array( $site['design'], array( 'journal', 'immersive', 'coast' ), true ) ? $story . $cards : $cards . $story;
		}
		return creative_agency_starter_group( $class, $hero, 'cl-front', true );
	}

	if ( 'catalog' === $role ) {
		$content = creative_agency_starter_text( $labels['catalog'], $level ) . creative_agency_starter_cards( $site, $level + 1 );
		$content = apply_filters( 'creative_agency_starter_catalog', $content, $site );
		$content .= $button;
	} elseif ( 'story' === $role ) {
		$copy = creative_agency_starter_text( $site['heading'], $level ) . creative_agency_starter_text( $site['body'] ) . $button;
		$content = creative_agency_starter_group( 'cl-feature', creative_agency_starter_image( $photos[4] ) . creative_agency_starter_group( 'cl-copy', $copy ) );
		$content .= creative_agency_starter_group( 'cl-strip', creative_agency_starter_image( $photos[5] ) . creative_agency_starter_image( $photos[0] ) );
	} else {
		$copy = creative_agency_starter_text( $site['cta'], $level ) . creative_agency_starter_text( $labels['notice'] );
		$form = '<!-- wp:shortcode -->' . $labels['form'] . '<!-- /wp:shortcode -->';
		$content = creative_agency_starter_group( 'cl-feature', creative_agency_starter_group( 'cl-copy', $copy . creative_agency_starter_image( $photos[5] ) ) .
			creative_agency_starter_group( 'cl-form', $form ) );
	}
	return creative_agency_starter_group( $class, $content, 'cl-' . $role, true );
}

function creative_agency_starter_cards( $site, $level ) {
	$cards = '';
	foreach ( $site['items'] as $index => $item ) {
		$cards .= creative_agency_starter_group( 'cl-card', creative_agency_starter_image( $site['photos'][ $index + 1 ] ) .
			creative_agency_starter_text( $item[0], $level, 'cl-item' ) . creative_agency_starter_text( $item[1] ) );
	}
	return creative_agency_starter_group( 'cl-cards', $cards );
}

function creative_agency_register_starter_sections() {
	static $registered = false;
	if ( $registered ) {
		return;
	}
	$registered = true;
	foreach ( creative_agency_get_starter_sites() as $site ) {
		foreach ( array( 'header', 'footer', 'home', 'catalog', 'story', 'contact' ) as $role ) {
			$pattern = $site[ $role ] ?? $site['pages'][ $role ]['pattern'];
			register_block_pattern( $pattern, array(
				'title'    => $site['title'] . ' / ' . ( $site['pages'][ $role ]['title'] ?? $role ),
				'inserter' => false,
				'content'  => creative_agency_starter_section( $site, $role ),
			) );
		}
	}
}
