/* PustakaSiswa - skrip umum */
(function () {
    'use strict';

    // ---- Validasi client-side (Bootstrap) : NFR-04 -------------------------------
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!form.checkValidity()) {
                ev.preventDefault();
                ev.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // ---- Konfirmasi aksi berbahaya: <a/button data-confirm="pesan"> ---------------
    document.addEventListener('click', function (ev) {
        var el = ev.target.closest('[data-confirm]');
        if (el && !window.confirm(el.getAttribute('data-confirm'))) {
            ev.preventDefault();
            ev.stopPropagation();
        }
    });

    // ---- Tampilkan / sembunyikan password ----------------------------------------
    document.querySelectorAll('.toggle-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.querySelector(btn.getAttribute('data-target'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });
    });

    // ---- Modal CRUD generik --------------------------------------------------------
    // Tombol:  data-bs-toggle="modal" data-bs-target="#modalForm" data-item='{"nama":"..."}'
    // Tombol "tambah" tidak membawa data-item -> form dikosongkan.
    document.querySelectorAll('.modal[data-crud]').forEach(function (modal) {
        modal.addEventListener('show.bs.modal', function (ev) {
            var trigger = ev.relatedTarget;
            if (!trigger) { return; }            // dibuka otomatis setelah error validasi
            var form = modal.querySelector('form');
            form.reset();
            form.classList.remove('was-validated');
            var item = trigger.getAttribute('data-item');
            var data = item ? JSON.parse(item) : null;
            form.querySelectorAll('[name]').forEach(function (f) {
                if (f.name === '_csrf' || f.name === 'aksi') { return; }
                if (data) {
                    f.value = data[f.name] !== undefined && data[f.name] !== null ? data[f.name] : '';
                } else {
                    f.value = f.getAttribute('data-default') || '';
                }
            });
            var title = modal.querySelector('.modal-title');
            if (title) { title.textContent = data ? title.getAttribute('data-edit') : title.getAttribute('data-add'); }
            modal.querySelectorAll('[data-only-add]').forEach(function (n) { n.classList.toggle('d-none', !!data); });
            modal.querySelectorAll('[data-only-edit]').forEach(function (n) { n.classList.toggle('d-none', !data); });
            modal.querySelectorAll('[data-pass-required]').forEach(function (n) { n.required = !data; });
        });
    });

    // Buka modal otomatis bila server mengembalikan error validasi
    var auto = document.querySelector('.modal[data-auto-open]');
    if (auto && window.bootstrap) { new bootstrap.Modal(auto).show(); }

    // Tutup alert flash otomatis
    setTimeout(function () {
        document.querySelectorAll('.alert-success.alert-dismissible').forEach(function (a) {
            if (window.bootstrap) { bootstrap.Alert.getOrCreateInstance(a).close(); }
        });
    }, 5000);
})();
