document.addEventListener('submit', function (e) {
  var msg = e.target.getAttribute('data-confirm');
  if (msg && !confirm(msg)) e.preventDefault();
});
document.addEventListener('change', function (e) {
  var target = e.target.getAttribute('data-preview');
  if (target && e.target.files && e.target.files[0]) {
    document.querySelector(target).src = URL.createObjectURL(e.target.files[0]);
  }
});
