(function () {
    var strip = document.querySelector('.session-strip');
    if (!strip) {
        return;
    }
    var remaining = 120;
    setInterval(function () {
        remaining -= 1;
        if (remaining <= 0) {
            window.location.href = 'logout.php?timeout=1';
        }
    }, 1000);
    document.onmousemove = document.onkeypress = document.onclick = function () {
        remaining = 120;
    };
}());

