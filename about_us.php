<h3 class="text-center">About Us</h3>
<hr>
<div>
    <?= is_file(__DIR__ . '/about_us.html') ? sanitize_rich_html((string)file_get_contents(__DIR__ . '/about_us.html')) : '' ?>
</div>
