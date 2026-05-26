<!-- Confirm Logout Modal -->
<div id="logoutModal"
     class="fixed inset-0 z-50 hidden items-center justify-center p-4"
     role="dialog" aria-modal="true">
  <div id="logoutBackdrop"
       class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-200 opacity-0"></div>
  <div id="logoutPanel"
       class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm p-6 transition-all duration-200 scale-95 opacity-0">
    <div class="flex items-center justify-center w-12 h-12 rounded-full bg-gray-100 mx-auto mb-4">
      <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
      </svg>
    </div>
    <h3 class="text-center text-base font-semibold text-gray-800 mb-1">Keluar dari aplikasi?</h3>
    <p class="text-center text-sm text-gray-500 mb-6">Sesi Anda akan diakhiri.</p>
    <div class="flex gap-3">
      <button type="button" onclick="closeLogoutModal()"
              class="flex-1 border border-gray-200 text-gray-600 font-medium py-2.5 rounded-xl text-sm hover:bg-gray-50 transition-colors">
        Batal
      </button>
      <a href="<?= BASE ?>/logout"
         class="flex-1 text-center bg-gray-800 hover:bg-gray-900 text-white font-medium py-2.5 rounded-xl text-sm transition-colors">
        Ya, Keluar
      </a>
    </div>
  </div>
</div>

<!-- Confirm Delete Modal -->
<div id="confirmModal"
     class="fixed inset-0 z-50 hidden items-center justify-center p-4"
     role="dialog" aria-modal="true" aria-labelledby="modalTitle">

  <!-- Backdrop -->
  <div id="modalBackdrop"
       class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-200 opacity-0"></div>

  <!-- Panel -->
  <div id="modalPanel"
       class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm p-6 transition-all duration-200 scale-95 opacity-0">

    <!-- Icon -->
    <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
      <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
      </svg>
    </div>

    <h3 id="modalTitle" class="text-center text-base font-semibold text-gray-800 mb-1">Hapus data ini?</h3>
    <p id="modalDesc" class="text-center text-sm text-gray-500 mb-6">Tindakan ini tidak dapat dibatalkan.</p>

    <div class="flex gap-3">
      <button type="button" onclick="closeModal()"
              class="flex-1 border border-gray-200 text-gray-600 font-medium py-2.5 rounded-xl text-sm hover:bg-gray-50 transition-colors">
        Batal
      </button>
      <form id="modalForm" method="POST" class="flex-1">
        <?= csrfField() ?>
        <input type="hidden" id="modalHiddenId" name="id" value="">
        <button type="submit"
                class="w-full bg-red-600 hover:bg-red-700 text-white font-medium py-2.5 rounded-xl text-sm transition-colors">
          Ya, Hapus
        </button>
      </form>
    </div>
  </div>
</div>

<script>
function confirmLogout() {
  const modal    = document.getElementById('logoutModal');
  const backdrop = document.getElementById('logoutBackdrop');
  const panel    = document.getElementById('logoutPanel');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  requestAnimationFrame(() => {
    backdrop.classList.replace('opacity-0', 'opacity-100');
    panel.classList.replace('scale-95',  'scale-100');
    panel.classList.replace('opacity-0', 'opacity-100');
  });
}

function closeLogoutModal() {
  const modal    = document.getElementById('logoutModal');
  const backdrop = document.getElementById('logoutBackdrop');
  const panel    = document.getElementById('logoutPanel');
  backdrop.classList.replace('opacity-100', 'opacity-0');
  panel.classList.replace('scale-100', 'scale-95');
  panel.classList.replace('opacity-100', 'opacity-0');
  setTimeout(() => { modal.classList.add('hidden'); modal.classList.remove('flex'); }, 200);
}

document.getElementById('logoutBackdrop').addEventListener('click', closeLogoutModal);

function confirmDelete(action, id, title, desc) {
  document.getElementById('modalForm').action   = action;
  document.getElementById('modalHiddenId').value = id;
  document.getElementById('modalTitle').textContent = title  || 'Hapus data ini?';
  document.getElementById('modalDesc').textContent  = desc   || 'Tindakan ini tidak dapat dibatalkan.';

  const modal    = document.getElementById('confirmModal');
  const backdrop = document.getElementById('modalBackdrop');
  const panel    = document.getElementById('modalPanel');

  modal.classList.remove('hidden');
  modal.classList.add('flex');

  requestAnimationFrame(() => {
    backdrop.classList.replace('opacity-0', 'opacity-100');
    panel.classList.replace('scale-95',  'scale-100');
    panel.classList.replace('opacity-0', 'opacity-100');
  });
}

function closeModal() {
  const modal    = document.getElementById('confirmModal');
  const backdrop = document.getElementById('modalBackdrop');
  const panel    = document.getElementById('modalPanel');

  backdrop.classList.replace('opacity-100', 'opacity-0');
  panel.classList.replace('scale-100', 'scale-95');
  panel.classList.replace('opacity-100', 'opacity-0');

  setTimeout(() => {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }, 200);
}

// Tutup saat klik backdrop
document.getElementById('modalBackdrop').addEventListener('click', closeModal);

// Tutup dengan Escape
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

// Auto-dismiss flash
setTimeout(() => {
  document.querySelectorAll('[data-flash]').forEach(el => {
    el.style.transition = 'opacity 0.5s';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 500);
  });
}, 3500);
</script>
</body>
</html>
