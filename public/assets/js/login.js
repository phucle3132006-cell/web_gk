for (const button of document.querySelectorAll('[data-password]')) {
    const password = document.getElementById(button.dataset.password);
    button.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        button.textContent = show ? 'Ẩn' : 'Hiện';
        button.setAttribute('aria-pressed', String(show));
    });
}

for (const bar of document.querySelectorAll('[data-seconds]')) {
    const end = Date.now() + Number(bar.dataset.seconds) * 1000;
    const label = bar.querySelector('[data-countdown]');
    const resend = bar.querySelector('button');
    const update = () => {
        const seconds = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        label.textContent = seconds ? `00:${String(seconds).padStart(2, '0')}` : 'Bạn có thể gửi lại mã.';
        if (seconds === 60) label.textContent = '01:00';
        resend.disabled = seconds > 0;
        if (!seconds) clearInterval(timer);
    };
    const timer = setInterval(update, 250);
    update();
}

for (const recipients of document.querySelectorAll('[data-recipients]')) {
    const form = recipients.closest('form');
    const update = () => {
        recipients.hidden = form.querySelector('[name="audience"]:checked').value !== 'SELECTED';
    };
    form.addEventListener('change', update);
    update();
}

// Adapted from Lucian UX/UI #026: one native input drives the visible digit slots.
for (const entry of document.querySelectorAll('.otp-entry')) {
    const input = entry.querySelector('input');
    const slots = entry.querySelectorAll('.otp-slots span');
    const update = () => {
        input.value = input.value.replace(/[^0-9]/g, '').slice(0, slots.length);
        slots.forEach((slot, index) => {
            slot.textContent = input.value[index] || '–';
        });
    };
    input.addEventListener('input', update);
    entry.classList.add('enhanced');
    update();
}

// Lucian UX/UI #436: require an explicit confirmation for deletion.
const deleteDialog = document.querySelector('#delete-dialog');
let pendingDelete;
let approvedDelete;
for (const form of document.querySelectorAll('[data-confirm]')) {
    form.addEventListener('submit', (event) => {
        if (approvedDelete === form) {
            approvedDelete = null;
            return;
        }
        if (!deleteDialog || typeof deleteDialog.showModal !== 'function') {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
            return;
        }
        event.preventDefault();
        pendingDelete = event.submitter;
        deleteDialog.returnValue = '';
        deleteDialog.showModal();
    });
}
deleteDialog?.addEventListener('close', () => {
    const button = pendingDelete;
    pendingDelete = null;
    if (button?.form && deleteDialog.returnValue === 'confirm') {
        approvedDelete = button.form;
        button.form.requestSubmit(button);
    }
});
