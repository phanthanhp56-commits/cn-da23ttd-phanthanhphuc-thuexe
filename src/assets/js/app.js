
// ===============================
// 1. CHUYỂN ĐỔI TAB ĐĂNG NHẬP
// ===============================
const authButtons = document.querySelectorAll('.auth-tabs button');
const authPanels = document.querySelectorAll('[data-auth-panel]');

authButtons.forEach(button => {
    button.addEventListener('click', () => {
        // Cập nhật trạng thái tab
        authButtons.forEach(tab => {
            tab.classList.remove('active');
            tab.setAttribute('aria-selected', 'false');
        });

        button.classList.add('active');
        button.setAttribute('aria-selected', 'true');

        // Hiển thị biểu mẫu tương ứng
        authPanels.forEach(panel => {
            panel.hidden = panel.dataset.authPanel !== button.dataset.tab;
        });
    });
});


// ===============================
// 2. ĐÓNG / MỞ SIDEBAR TRÊN MOBILE
// ===============================
const sidebar = document.getElementById('sidebar');
const mobileToggle = document.getElementById('mobile-toggle');

mobileToggle?.addEventListener('click', () => {
    sidebar?.classList.toggle('open');
});


// ===============================
// 3. MỞ FORM ĐẶT XE
// ===============================
function openBooking(id, name) {
    const vehicleId = document.getElementById('booking-vehicle-id');
    const bookingTitle = document.getElementById('booking-title');
    const bookingDialog = document.getElementById('booking-dialog');

    if (!vehicleId || !bookingTitle || !bookingDialog) return;

    vehicleId.value = id;
    bookingTitle.textContent = name;
    bookingDialog.showModal();
}


// ===============================
// 4. CHỈNH SỬA THÔNG TIN XE
// ===============================
function editVehicle(vehicle) {
    document.getElementById('vehicle-id').value = vehicle.id;
    document.getElementById('vehicle-name').value = vehicle.name;
    document.getElementById('vehicle-brand').value = vehicle.brand;
    document.getElementById('vehicle-type').value = vehicle.type;
    document.getElementById('vehicle-plate').value = vehicle.plate;
    document.getElementById('vehicle-seats').value = vehicle.seats;
    document.getElementById('vehicle-price').value = vehicle.price;
    document.getElementById('vehicle-status').value = vehicle.status;
    document.getElementById('vehicle-description').value = vehicle.description;
    const preview = document.getElementById('vehicle-image-preview');
    const previewImage = document.getElementById('vehicle-image-preview-src');
    document.getElementById('vehicle-image').value = '';
    if (preview && previewImage) {
        if (vehicle.image) {
            previewImage.src = vehicle.image + '?v=20261127';
            preview.hidden = false;
        } else {
            previewImage.removeAttribute('src');
            preview.hidden = true;
        }
    }

    document.getElementById('editor-title').textContent =
        'Cập nhật thông tin xe';

    document.getElementById('vehicle-editor')
        .scrollIntoView({ behavior: 'smooth' });
}


// ===============================
// 5. LÀM MỚI FORM XE
// ===============================
function resetVehicleForm() {
    const form = document.querySelector('#vehicle-editor form');

    if (!form) return;

    form.reset();

    document.getElementById('vehicle-id').value = '';

    document.getElementById('editor-title').textContent =
        'Thêm xe vào đội xe';

    const preview = document.getElementById('vehicle-image-preview');
    const previewImage = document.getElementById('vehicle-image-preview-src');
    if (preview && previewImage) {
        preview.hidden = true;
        previewImage.removeAttribute('src');
    }
}

function previewVehicleImage(input) {
    const preview = document.getElementById('vehicle-image-preview');
    const previewImage = document.getElementById('vehicle-image-preview-src');
    if (!preview || !previewImage) return;

    if (input.files && input.files[0]) {
        previewImage.src = URL.createObjectURL(input.files[0]);
        preview.hidden = false;
    } else {
        preview.hidden = true;
    }
}

