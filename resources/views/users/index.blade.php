@extends('layouts.app')

@section('title', 'Kelola Pengguna - SIMAK ATMI')

@section('content')
<style>
    /* PAGE HEADER */
    .header-section {
        margin-bottom: 24px;
    }

    .page-title {
        font-size: 32px;
        font-weight: 800;
        color: #000000;
        margin-bottom: 20px;
    }

    /* FILTER BAR & TOMBOL TAMBAH PENGGUNA */
    .action-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 28px;
        gap: 16px;
        flex-wrap: wrap;
    }

    .search-box {
        position: relative;
        flex: 1;
        max-width: 340px;
    }

    .search-box i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #9CA3AF;
        font-size: 14px;
    }

    .search-input {
        width: 100%;
        padding: 10px 14px 10px 40px;
        background-color: #FFFFFF; 
        border: 1px solid #D1D5DB; 
        border-radius: 10px;
        font-size: 13.5px;
        color: #1F2937;
        outline: none;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); 
        transition: all 0.2s ease;
    }

    .search-input:focus {
        border-color: #074768; 
        box-shadow: 0 0 0 3px rgba(7, 71, 104, 0.12);
    }

    /* TOMBOL TAMBAH PENGGUNA (#FBAA19) */
    .btn-tambah-pengguna {
        background-color: #FBAA19;
        color: #FFFFFF;
        border: none;
        padding: 10px 22px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 10px rgba(251, 170, 25, 0.25);
        transition: opacity 0.2s;
    }
    .btn-tambah-pengguna:hover { opacity: 0.9; }

    /* GRID USER CARDS */
    .users-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 20px;
    }

    /* USER CARD INDIVIDUAL */
    .user-card-item {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 24px 16px;
        text-align: center;
        box-shadow: 2px 4px 10px rgba(0, 0, 0, 0.1);
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .user-avatar-icon {
        font-size: 54px;
        color: #074768;
        margin-bottom: 10px;
    }

    .user-card-name {
        font-size: 18px;
        font-weight: 800;
        color: #000000;
        margin-bottom: 4px;
    }

    .user-card-role {
        background: #D1D5DB;
        color: #4B5563;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 12px;
        border-radius: 12px;
        margin-bottom: 20px;
        display: inline-block;
    }

    /* AKSI EDIT & HAPUS BUTTONS */
    .card-actions-row {
        display: flex;
        gap: 20px;
        justify-content: center;
        align-items: center;
        width: 100%;
    }

    .btn-action-wrapper {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        background: none;
        border: none;
    }

    .btn-card-edit {
        background-color: rgba(97, 168, 255, 0.21);
        color: #4649FF;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        border: none;
    }

    .btn-card-delete {
        background-color: rgba(255, 107, 107, 0.21);
        color: #F10000;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        border: none;
    }

    .action-label {
        font-size: 11px;
        font-weight: 700;
        color: #1F2937;
    }

    /* MODALS SYSTEM STYLING */
    .modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.4);
        z-index: 3500;
        align-items: center;
        justify-content: center;
    }
    .modal-overlay.active { display: flex; }

    .modal-box-user {
        background: #FFFFFF;
        border-radius: 20px;
        padding: 32px;
        width: 100%;
        max-width: 460px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }

    .modal-user-title {
        font-size: 20px;
        font-weight: 800;
        color: #000000;
        margin-bottom: 24px;
    }

    .form-group-modal {
        margin-bottom: 16px;
    }

    .form-group-modal label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #000000;
        margin-bottom: 6px;
    }

    .input-modal-gray {
        width: 100%;
        padding: 10px 14px;
        background-color: #EFEFEF;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        font-size: 13px;
        color: #1F2937;
        outline: none;
    }

    select.input-modal-gray {
        appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23374151'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 14px center;
        background-size: 20px;
        cursor: pointer;
    }

    .modal-footer-actions {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 28px;
    }

    .btn-modal-cancel {
        background-color: #E5E7EB;
        border: 1px solid #D1D5DB;
        padding: 9px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #374151;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .btn-modal-submit {
        background-color: #FBAA19;
        color: #FFFFFF;
        border: none;
        padding: 10px 28px;
        border-radius: 10px;
        font-weight: 800;
        font-size: 14px;
        cursor: pointer;
    }

    /* WARNING MODAL HAPUS (#FB1919) */
    .delete-modal-box {
        background: #FFFFFF;
        border-radius: 20px;
        padding: 36px 28px;
        width: 100%;
        max-width: 440px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }

    .delete-modal-text {
        font-size: 18px;
        font-weight: 700;
        color: #000000;
        margin-bottom: 28px;
    }

    .delete-modal-actions {
        display: flex;
        justify-content: center;
        gap: 16px;
    }

    .btn-modal-delete-cancel {
        background: #FFFFFF;
        border: 1.5px solid #FB1919;
        color: #FB1919;
        padding: 10px 32px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        width: 120px;
    }

    .btn-modal-delete-confirm {
        background-color: #FB1919;
        border: 1.5px solid #FB1919;
        color: #FFFFFF;
        padding: 10px 32px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        width: 120px;
    }
</style>

<!-- HEADER PAGE -->
<div class="header-section">
    <h1 class="page-title">Kelola Pengguna</h1>

    <!-- ACTION BAR -->
    <div class="action-bar">
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" class="search-input" placeholder="Cari pengguna">
        </div>

        <button class="btn-tambah-pengguna" onclick="openUserModal('add')">
            <i class="fa-solid fa-circle-plus"></i> Tambah Pengguna
        </button>
    </div>
</div>

<!-- GRID USER CARDS -->
<div class="users-grid">
    <!-- Card 1 -->
    <div class="user-card-item">
        <i class="fa-solid fa-circle-user user-avatar-icon"></i>
        <div class="user-card-name">Jane Doe</div>
        <span class="user-card-role">Staff Finance</span>
        <div class="card-actions-row">
            <button class="btn-action-wrapper" onclick="openUserModal('edit', 'Jane Doe', 'janedoe', 'Staff Finance')">
                <div class="btn-card-edit"><i class="fa-regular fa-pen-to-square"></i></div>
                <span class="action-label">Edit</span>
            </button>
            <button class="btn-action-wrapper" onclick="openDeleteModal()">
                <div class="btn-card-delete"><i class="fa-regular fa-trash-can"></i></div>
                <span class="action-label">Hapus</span>
            </button>
        </div>
    </div>

    <!-- Card 2 -->
    <div class="user-card-item">
        <i class="fa-solid fa-circle-user user-avatar-icon"></i>
        <div class="user-card-name">John Doe</div>
        <span class="user-card-role">Staff Finance</span>
        <div class="card-actions-row">
            <button class="btn-action-wrapper" onclick="openUserModal('edit', 'John Doe', 'johndoe', 'Staff Finance')">
                <div class="btn-card-edit"><i class="fa-regular fa-pen-to-square"></i></div>
                <span class="action-label">Edit</span>
            </button>
            <button class="btn-action-wrapper" onclick="openDeleteModal()">
                <div class="btn-card-delete"><i class="fa-regular fa-trash-can"></i></div>
                <span class="action-label">Hapus</span>
            </button>
        </div>
    </div>

    <!-- Card 3 -->
    <div class="user-card-item">
        <i class="fa-solid fa-circle-user user-avatar-icon"></i>
        <div class="user-card-name">Jane Doe</div>
        <span class="user-card-role">Staff Finance</span>
        <div class="card-actions-row">
            <button class="btn-action-wrapper" onclick="openUserModal('edit', 'Jane Doe', 'janedoe2', 'Staff Finance')">
                <div class="btn-card-edit"><i class="fa-regular fa-pen-to-square"></i></div>
                <span class="action-label">Edit</span>
            </button>
            <button class="btn-action-wrapper" onclick="openDeleteModal()">
                <div class="btn-card-delete"><i class="fa-regular fa-trash-can"></i></div>
                <span class="action-label">Hapus</span>
            </button>
        </div>
    </div>

    <!-- Card 4 -->
    <div class="user-card-item">
        <i class="fa-solid fa-circle-user user-avatar-icon"></i>
        <div class="user-card-name">John Doe</div>
        <span class="user-card-role">Staff Finance</span>
        <div class="card-actions-row">
            <button class="btn-action-wrapper" onclick="openUserModal('edit', 'John Doe', 'johndoe2', 'Staff Finance')">
                <div class="btn-card-edit"><i class="fa-regular fa-pen-to-square"></i></div>
                <span class="action-label">Edit</span>
            </button>
            <button class="btn-action-wrapper" onclick="openDeleteModal()">
                <div class="btn-card-delete"><i class="fa-regular fa-trash-can"></i></div>
                <span class="action-label">Hapus</span>
            </button>
        </div>
    </div>
</div>

<!-- MODAL FORM TAMBAH / EDIT PENGGUNA -->
<div class="modal-overlay" id="userFormModal">
    <div class="modal-box-user">
        <h3 class="modal-user-title" id="userModalTitle">Tambah Pengguna</h3>
        <form action="#" method="POST">
            <div class="form-group-modal">
                <label>Nama Pengguna</label>
                <input type="text" class="input-modal-gray" id="inputNama" placeholder="Masukkan nama pengguna" required>
            </div>
            <div class="form-group-modal">
                <label>Username</label>
                <input type="text" class="input-modal-gray" id="inputUsername" placeholder="Username" required>
            </div>
            <div class="form-group-modal">
                <label>Password</label>
                <input type="password" class="input-modal-gray" placeholder="Password" required>
            </div>
            <div class="form-group-modal">
                <label>Peran</label>
                <select class="input-modal-gray" id="selectPeran" required>
                    <option value="" disabled selected>Pilih Peran Pengguna</option>
                    <option value="Staff Finance">Staff Finance</option>
                    <option value="Admin">Admin</option>
                    <option value="Kepula/Manager">Kepala / Manager Finance</option>
                </select>
            </div>

            <div class="modal-footer-actions">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('userFormModal')">Batal</button>
                <button type="submit" class="btn-modal-submit" id="btnModalSubmit">Tambah</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL WARNING HAPUS (#FB1919) -->
<div class="modal-overlay" id="deleteUserModal">
    <div class="delete-modal-box">
        <div class="delete-modal-text">
            Anda yakin akan menghapus pengguna ini?
        </div>
        <div class="delete-modal-actions">
            <button type="button" class="btn-modal-delete-cancel" onclick="closeModal('deleteUserModal')">Batal</button>
            <button type="button" class="btn-modal-delete-confirm" onclick="closeModal('deleteUserModal')">Hapus</button>
        </div>
    </div>
</div>

<script>
    function openUserModal(mode, nama = '', username = '', peran = '') {
        const title = document.getElementById('userModalTitle');
        const submitBtn = document.getElementById('btnModalSubmit');

        if (mode === 'edit') {
            title.innerText = 'Edit Pengguna';
            submitBtn.innerText = 'Simpan';
            document.getElementById('inputNama').value = nama;
            document.getElementById('inputUsername').value = username;
            document.getElementById('selectPeran').value = peran;
        } else {
            title.innerText = 'Tambah Pengguna';
            submitBtn.innerText = 'Tambah';
            document.getElementById('inputNama').value = '';
            document.getElementById('inputUsername').value = '';
            document.getElementById('selectPeran').value = '';
        }

        document.getElementById('userFormModal').classList.add('active');
    }

    function openDeleteModal() {
        document.getElementById('deleteUserModal').classList.add('active');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }
</script>
@endsection