document.addEventListener('DOMContentLoaded', function () {
  var sidebar = document.getElementById('appSidebar');
  var toggle = document.getElementById('sidebarToggle');
  var overlay = document.createElement('div');
  overlay.className = 'mobile-overlay';
  document.body.appendChild(overlay);
  if (toggle && sidebar) {
    toggle.addEventListener('click', function () {
      sidebar.classList.toggle('show');
      overlay.classList.toggle('show');
    });
    overlay.addEventListener('click', function () {
      sidebar.classList.remove('show');
      overlay.classList.remove('show');
    });
  }

  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById(button.dataset.passwordToggle);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      button.innerHTML = input.type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    });
  });

  document.querySelectorAll('[data-confirm-delete]').forEach(function (button) {
    button.addEventListener('click', function (event) {
      event.preventDefault();
      var form = button.closest('form');
      if (!window.Swal) {
        if (window.confirm('Hapus data ini?')) form.submit();
        return;
      }
      Swal.fire({ title: 'Hapus data?', text: 'Tindakan ini tidak dapat dibatalkan.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e46d70', cancelButtonText: 'Batal', confirmButtonText: 'Ya, hapus' }).then(function (result) {
        if (result.isConfirmed && form) form.submit();
      });
    });
  });

  function refreshPicker(select) {
    var picker = select && select._picker;
    if (!picker) return;
    picker.list.innerHTML = '';
    Array.from(select.options).forEach(function (option) {
      if (!option.value || option.hidden) return;
      var item = document.createElement('button');
      item.type = 'button';
      item.className = 'custom-picker-option' + (option.selected ? ' selected' : '');
      item.textContent = option.textContent;
      item.dataset.value = option.value;
      item.addEventListener('click', function () {
        select.value = option.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        picker.trigger.textContent = option.textContent;
        picker.wrapper.classList.remove('picker-open');
        picker.search.value = '';
        refreshPicker(select);
      });
      picker.list.appendChild(item);
    });
    var selected = select.options[select.selectedIndex];
    picker.trigger.textContent = selected && selected.value ? selected.textContent : (select.dataset.placeholder || 'Pilih');
  }

  document.querySelectorAll('[data-transaction-type]').forEach(function (typeSelect) {
    var categorySelect = document.querySelector(typeSelect.dataset.categoryTarget);
    if (!categorySelect) return;
    var update = function () {
      Array.from(categorySelect.options).forEach(function (option) {
        if (!option.value) return;
        option.hidden = option.dataset.type !== typeSelect.value;
      });
      if (categorySelect.selectedOptions.length && categorySelect.selectedOptions[0].hidden) categorySelect.value = '';
      refreshPicker(categorySelect);
    };
    typeSelect.addEventListener('change', update);
    update();
  });

  document.querySelectorAll('[data-searchable-select]').forEach(function (select) {
    var wrapper = select.closest('.custom-select-wrap');
    if (!wrapper) return;
    wrapper.classList.add('picker-enhanced');
    var trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'custom-picker-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    var menu = document.createElement('div');
    menu.className = 'custom-picker-menu';
    var search = document.createElement('input');
    search.type = 'search';
    search.className = 'form-control custom-picker-search';
    search.placeholder = 'Cari pilihan...';
    search.setAttribute('aria-label', 'Cari pilihan');
    var list = document.createElement('div');
    list.className = 'custom-picker-list';
    menu.appendChild(search);
    menu.appendChild(list);
    wrapper.appendChild(trigger);
    wrapper.appendChild(menu);
    select.classList.add('enhanced-select-source');
    var picker = { wrapper: wrapper, trigger: trigger, menu: menu, search: search, list: list };
    select._picker = picker;
    trigger.addEventListener('click', function () {
      var open = wrapper.classList.toggle('picker-open');
      trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { search.value = ''; refreshPicker(select); search.focus(); }
    });
    search.addEventListener('input', function () {
      var query = search.value.toLowerCase();
      Array.from(list.children).forEach(function (item) { item.hidden = !item.textContent.toLowerCase().includes(query); });
    });
    select.addEventListener('change', function () { refreshPicker(select); });
    document.addEventListener('click', function (event) {
      if (!wrapper.contains(event.target)) {
        wrapper.classList.remove('picker-open');
        trigger.setAttribute('aria-expanded', 'false');
      }
    });
    refreshPicker(select);
  });

  document.querySelectorAll('[data-avatar-input]').forEach(function (input) {
    input.addEventListener('change', function () {
      var target = document.getElementById(input.dataset.avatarInput);
      var file = input.files && input.files[0];
      if (!target || !file || !file.type.startsWith('image/')) return;
      var reader = new FileReader();
      reader.onload = function (event) {
        var img = target.querySelector('img');
        if (!img) {
          img = document.createElement('img');
          target.textContent = '';
          target.appendChild(img);
        }
        img.src = event.target.result;
        img.alt = 'Pratinjau foto profil';
      };
      reader.readAsDataURL(file);
    });
  });
});
