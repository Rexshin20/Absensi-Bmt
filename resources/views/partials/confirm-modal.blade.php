{{-- Konfirmasi hapus bergaya aplikasi, menggantikan confirm() bawaan browser. --}}
<div class="modal-root" id="confirm-modal">
    <div class="modal-backdrop" data-confirm-cancel></div>

    <div class="modal-paper modal-confirm" role="alertdialog" aria-modal="true" aria-labelledby="confirm-modal-title" aria-describedby="confirm-modal-message">
        <div class="modal-header">
            <div class="modal-confirm-head">
                <span class="modal-confirm-icon">
                    <x-icon name="AlertCircleOutline" />
                </span>
                <div>
                    <div class="modal-title" id="confirm-modal-title">Hapus data?</div>
                    <p class="modal-subheader" id="confirm-modal-message" data-confirm-message>
                        Data yang dihapus tidak bisa dikembalikan.
                    </p>
                </div>
            </div>
        </div>

        <div class="modal-actions">
            <button type="button" class="btn btn-text" data-confirm-cancel>Batal</button>
            <button type="button" class="btn btn-error btn-contained" data-confirm-ok>Ya, hapus</button>
        </div>
    </div>
</div>
