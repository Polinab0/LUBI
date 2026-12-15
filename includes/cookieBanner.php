
<?php if (!cookieChoiceMade()): ?>

<div class="cookie-banner">

    <p>
        LUBI uses essential cookies to keep you logged in.
        You can choose whether to accept optional cookies.
    </p>

    <form method="POST">

        <button type="submit" name="accept_cookies">
            Accept cookies
        </button>

        <button type="submit" name="decline_cookies">
            Decline optional cookies
        </button>

    </form>

</div>

<?php endif; ?>
