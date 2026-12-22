document.querySelectorAll('.visibility-toggle').forEach(function (b) {
  b.addEventListener('click', function () {
    var i = b.parentNode.querySelector('input');
    i.type = i.type === 'password' ? 'text' : 'password';
  });
});
