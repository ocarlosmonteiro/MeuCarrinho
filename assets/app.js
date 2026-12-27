document.querySelectorAll('[data-open]').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById(button.dataset.open)?.showModal();
    });
});

document.querySelectorAll('[data-close]').forEach((button) => {
    button.addEventListener('click', () => {
        button.closest('dialog')?.close();
    });
});

document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
});

document.querySelectorAll('.tab').forEach((tab) => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.tab').forEach((item) => {
            item.classList.remove('active');
        });
        document.querySelectorAll('.auth-form').forEach((form) => {
            form.classList.add('hidden');
        });

        tab.classList.add('active');
        document.getElementById(tab.dataset.panel)?.classList.remove('hidden');
    });
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

const itemForm = document.getElementById('item-form');

if (itemForm) {
    const itemName = document.querySelector('[name="item_name"][form="item-form"]');
    const quantity = document.querySelector('[name="quantity"][form="item-form"]');
    const unitPrice = document.querySelector('[name="unit_price"][form="item-form"]');
    const totalLabel = document.getElementById('new-item-total');
    const formatMoney = (value) => {
        return 'R$ ' + Number(value || 0).toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    };
    const updatePreview = () => {
        totalLabel.textContent = formatMoney(
            (parseFloat(quantity.value) || 0) * (parseFloat(unitPrice.value) || 0),
        );
    };

    [quantity, unitPrice].forEach((input) => {
        input.addEventListener('input', updatePreview);
    });
    updatePreview();

    document.querySelectorAll('[data-edit]').forEach((button) => {
        button.addEventListener('click', () => {
            itemForm.elements.action.value = 'update';
            itemForm.elements.item_id.value = button.dataset.id;
            itemName.value = button.dataset.name;
            quantity.value = button.dataset.quantity;
            unitPrice.value = button.dataset.price;

            document.getElementById('cancel-inline-edit').hidden = false;
            itemForm.querySelector('[type="submit"]').textContent = '✓';
            updatePreview();
            itemName.focus();
            document.getElementById('new-item-row').scrollIntoView({
                behavior: 'smooth',
                block: 'nearest',
            });
        });
    });

    document.getElementById('cancel-inline-edit').addEventListener('click', () => {
        itemForm.reset();
        itemForm.elements.action.value = 'add';
        itemForm.elements.item_id.value = '';
        itemName.value = '';
        quantity.value = '1';
        unitPrice.value = '0';

        document.getElementById('cancel-inline-edit').hidden = true;
        itemForm.querySelector('[type="submit"]').textContent = '＋';
        updatePreview();
    });

    const budgetInput = document.getElementById('budget-input');
    const remaining = document.getElementById('budget-remaining');
    const grandTotal = document.getElementById('grand-total');

    const updateBudget = () => {
        if (!budgetInput || !remaining) {
            return;
        }

        if (budgetInput.value === '') {
            remaining.textContent = '—';
            remaining.classList.remove('over-budget');
            return;
        }

        const difference =
            (parseFloat(budgetInput.value) || 0)
            - parseFloat(grandTotal.dataset.total || '0');

        remaining.textContent = formatMoney(difference);
        remaining.classList.toggle('over-budget', difference < 0);
    };

    budgetInput?.addEventListener('input', updateBudget);

    itemForm.addEventListener('submit', () => {
        let budgetField = itemForm.querySelector('[name="budget"]');

        if (!budgetField) {
            budgetField = document.createElement('input');
            budgetField.type = 'hidden';
            budgetField.name = 'budget';
            itemForm.appendChild(budgetField);
        }

        budgetField.value = budgetInput?.value ?? '';
    });
}

document.querySelectorAll('[data-edit-user]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById('edit-user');
        const form = dialog.querySelector('form');

        form.elements.user_id.value = button.dataset.id;
        form.elements.name.value = button.dataset.name;
        form.elements.email.value = button.dataset.email;
        form.elements.is_admin.checked = button.dataset.admin === '1';
        dialog.showModal();
    });
});
