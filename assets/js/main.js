$(document).ready(function () {
    var $userMenu = $('.user-menu');
    var $userTrigger = $('.user-trigger');

    function openMenu() {
        $userMenu.addClass('open');
        $userTrigger.attr('aria-expanded', 'true');
    }

    function closeMenu() {
        $userMenu.removeClass('open');
        $userTrigger.attr('aria-expanded', 'false');
    }

    $userMenu.hover(
        function () {
            openMenu();
        },
        function () {
            closeMenu();
        }
    );

    $userTrigger.on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();

        if ($userMenu.hasClass('open')) {
            closeMenu();
        } else {
            openMenu();
        }
    });

    $(document).on('click', function (e) {
        if ($(e.target).closest('.user-menu').length === 0) {
            closeMenu();
        }
    });

    $('.print-invoice-btn').on('click', function () {
        window.print();
    });

    $('.cart-qty-input').on('change', function () {
        $('#cart-form').submit();
    });

    // Slider event handlers
    $('.slider-prev').on('click', function () {
        slideImage(-1);
    });

    $('.slider-next').on('click', function () {
        slideImage(1);
    });

    $('.dot').on('click', function () {
        var slideIndex = $(this).data('slide');
        currentSlide(slideIndex);
    });

    // Confirm dialogs for forms
    $('.cancel-order-form').on('submit', function (e) {
        if (!confirm('Cancel this order?')) {
            e.preventDefault();
        }
    });

    $('.delete-order-form').on('submit', function (e) {
        if (!confirm('Delete this order?')) {
            e.preventDefault();
        }
    });

    $('.delete-review-form').on('submit', function (e) {
        if (!confirm('Delete this review?')) {
            e.preventDefault();
        }
    });

    $('.block-user-btn').on('click', function (e) {
        if (!confirm('Are you sure you want to block this user?')) {
            e.preventDefault();
        }
    });

    $('.unblock-user-btn').on('click', function (e) {
        if (!confirm('Are you sure you want to unblock this user?')) {
            e.preventDefault();
        }
    });

    $('.delete-user-btn').on('click', function (e) {
        if (!confirm('Delete this user account? This action cannot be undone. All user data, orders, and favorites will be permanently deleted.')) {
            e.preventDefault();
        }
    });

    if (document.getElementsByClassName("slider-image").length > 0) {
        showSlides(slideIndex);
    }
});

// Product Image Slider
let slideIndex = 0;

function slideImage(n) {
    showSlides(slideIndex += n);
}

function currentSlide(n) {
    showSlides(slideIndex = n);
}

function showSlides(n) {
    let slides = document.getElementsByClassName("slider-image");
    let dots = document.getElementsByClassName("dot");
    let track = document.getElementById("slider-track");
    if (slides.length === 0 || !track) {
        return;
    }
    if (n >= slides.length) { slideIndex = 0; }
    if (n < 0) { slideIndex = slides.length - 1; }
    track.style.transform = "translateX(-" + (slideIndex * 100) + "%)";
    for (let i = 0; i < dots.length; i++) {
        dots[i].classList.remove("active");
    }
    if (dots.length > 0) {
        dots[slideIndex].classList.add("active");
    }
}