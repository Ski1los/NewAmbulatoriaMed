<?php
/**
 * Комментарии (используются редко, но шаблон обязателен).
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="amb-section--tight" style="padding-top:24px">
	<?php if ( have_comments() ) : ?>
		<h2 style="font-size:1.3rem">Комментарии (<?php echo (int) get_comments_number(); ?>)</h2>
		<ol class="comment-list" style="list-style:none;padding:0">
			<?php
			wp_list_comments( array(
				'style'      => 'ol',
				'short_ping' => true,
				'avatar_size'=> 48,
			) );
			?>
		</ol>
		<?php the_comments_pagination( array( 'class' => 'pagination' ) ); ?>
	<?php endif; ?>

	<?php
	comment_form( array(
		'class_submit' => 'btn',
		'title_reply'  => 'Оставить комментарий',
	) );
	?>
</section>
