/* Lists the chosen files and blocks submitting when they break the limits. */
document.querySelectorAll('[data-psy-files]').forEach(function (box) {
  var input = box.querySelector('input'), list = box.querySelector('ul');
  input.addEventListener('change', function () {
    var files = Array.prototype.slice.call(input.files), total = 0, big = false;
    list.textContent = '';
    files.forEach(function (f) {
      var li = document.createElement('li');
      li.textContent = f.name + ' (' + (f.size / 1048576).toFixed(1) + ' MB)';
      list.appendChild(li);
      total += f.size;
      if (f.size > +box.dataset.size) big = true;
    });
    var bad = files.length > +box.dataset.max || big || total > +box.dataset.total;
    input.setCustomValidity(bad ? 'Too many or too large files. ' + box.querySelector('small').textContent : '');
    if (bad) input.reportValidity();
  });
});
