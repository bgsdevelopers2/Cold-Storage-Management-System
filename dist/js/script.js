function start_loader() {
    if ($('#preloader').length === 0) {
        $('body').append('<div id="preloader"><div class="loader-holder"><div></div><div></div><div></div><div></div></div></div>');
    }
    clearTimeout(window.__preloaderSafetyTimer);
    window.__preloaderSafetyTimer = setTimeout(function() {
        $('#preloader').remove();
    }, 12000);
}

function end_loader() {
    clearTimeout(window.__preloaderSafetyTimer);
    $('#preloader').fadeOut('fast', function() {
        $(this).remove();
    });
}

window.alert_toast = function($msg = 'TEST', $bg = 'success', $pos = '') {
    var Toast = Swal.mixin({
        toast: true,
        position: $pos || 'top',
        showConfirmButton: false,
        timer: 3500
    });
    Toast.fire({
        icon: $bg,
        title: $msg
    });
};

$(document).ready(function() {
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (csrfMeta) {
        $.ajaxSetup({
            headers: {
                'X-CSRF-Token': csrfMeta.getAttribute('content') || ''
            }
        });
    }

    // Admin / Staff Login
    $('#login-frm').submit(function(e) {
        e.preventDefault();
        start_loader();
        $('.err_msg').remove();
        $.ajax({
            url: _base_url_ + 'classes/Login.php?f=login',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            error: function(err) {
                console.log(err);
                var _frm = $('#login-frm');
                _frm.prepend("<div class='alert alert-danger text-white err_msg'><i class='fa fa-exclamation-triangle'></i> Unable to sign in right now. Please refresh and try again.</div>");
                end_loader();
            },
            success: function(resp) {
                if (resp && resp.status === 'success') {
                    location.replace(_base_url_ + 'admin/');
                    return;
                }
                var _frm = $('#login-frm');
                var msgText = (resp && resp.status === 'notverified')
                    ? 'Your Account is not yet verified.'
                    : ((resp && resp.msg) ? resp.msg : 'Incorrect username or password');
                var _msg = $("<div class='alert alert-danger text-white err_msg'><i class='fa fa-exclamation-triangle'></i> </div>").append(document.createTextNode(msgText));
                _frm.prepend(_msg);
                _frm.find('input').addClass('is-invalid');
                $('[name="username"]').focus();
                end_loader();
            }
        });
    });

    // System Info
    $('#system-frm').submit(function(e) {
        e.preventDefault();
        start_loader();
        $('.err_msg').remove();
        $.ajax({
            url: _base_url_ + 'classes/SystemSettings.php?f=update_settings',
            data: new FormData($(this)[0]),
            cache: false,
            contentType: false,
            processData: false,
            method: 'POST',
            dataType: 'json',
            error: function(err) {
                console.log(err);
                $('#msg').html('<div class="alert alert-danger err_msg">An error occurred while saving system settings.</div>');
                end_loader();
            },
            success: function(resp) {
                if (resp === 1 || (resp && resp.status === 'success')) {
                    location.reload();
                } else {
                    var msg = (resp && resp.msg) ? resp.msg : 'An error occurred.';
                    $('#msg').html($('<div class="alert alert-danger err_msg"></div>').text(msg));
                    end_loader();
                }
            }
        });
    });
});
