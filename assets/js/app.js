(() => {
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const sidebar = document.getElementById('sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => document.body.classList.toggle('menu-open'));
        document.querySelectorAll('[data-menu-close]').forEach((el) => el.addEventListener('click', () => document.body.classList.remove('menu-open')));
    }

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (form && !window.confirm(form.dataset.confirm || 'Continue with this action?')) event.preventDefault();
    });

    const dataNode = document.getElementById('medicine-data');
    if (dataNode) setupPos(JSON.parse(dataNode.textContent || '[]'));
    const cashierDataNode = document.getElementById('cashier-medicine-data');
    if (cashierDataNode) setupCashierFinder(JSON.parse(cashierDataNode.textContent || '[]'));
    if (document.getElementById('prescription-form')) setupPrescriptionBuilder();

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!input) return;
        toggle.addEventListener('click', () => {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            toggle.textContent = visible ? 'Hide' : 'Show';
            toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            toggle.setAttribute('aria-pressed', String(visible));
        });
    });

    function setupCashierFinder(medicines) {
        const search = document.getElementById('cashier-medicine-search');
        const results = document.getElementById('cashier-medicine-results');
        const render = () => {
            const term = search.value.trim().toLowerCase();
            results.replaceChildren();
            if (!term) {
                const prompt = document.createElement('div'); prompt.className = 'finder-empty'; prompt.textContent = 'Start typing to see matching medicines.'; results.append(prompt); return;
            }
            const matches = medicines.filter((medicine) => `${medicine.medicine_name} ${medicine.generic_name} ${medicine.dosage_strength || ''}`.toLowerCase().includes(term)).slice(0, 6);
            if (!matches.length) {
                const empty = document.createElement('div'); empty.className = 'finder-empty'; empty.textContent = 'No matching medicine found. Try another name or strength.'; results.append(empty); return;
            }
            matches.forEach((medicine) => {
                const row = document.createElement('article'); row.className = 'cashier-medicine-result';
                const copy = document.createElement('div'); copy.className = 'cashier-medicine-copy';
                const title = document.createElement('strong'); title.textContent = medicine.medicine_name;
                const detail = document.createElement('small'); detail.textContent = `${medicine.generic_name}${medicine.dosage_strength ? ` · ${medicine.dosage_strength}` : ''}`;
                const price = document.createElement('small'); price.className = 'cashier-medicine-price'; price.textContent = `${new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(medicine.selling_price))} per ${medicine.unit}`;
                copy.append(title, detail, price);
                const stock = document.createElement('span'); stock.className = `cashier-stock${Number(medicine.available_stock) < 1 ? ' cashier-stock-empty' : ''}`;
                stock.textContent = Number(medicine.available_stock) < 1 ? 'Out of stock' : `${Number(medicine.available_stock).toLocaleString()} ${medicine.unit} available`;
                const action = document.createElement('a'); action.className = Number(medicine.available_stock) < 1 ? 'button button-small button-secondary' : 'button button-small button-primary';
                action.href = Number(medicine.available_stock) < 1 ? medicine.stock_url : medicine.sell_url;
                action.textContent = Number(medicine.available_stock) < 1 ? 'Review stock' : 'Sell';
                row.append(copy, stock, action); results.append(row);
            });
        };
        search.addEventListener('input', render);
        document.addEventListener('keydown', (event) => {
            if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { event.preventDefault(); search.focus(); }
            if (event.key === 'Escape' && document.activeElement === search) { search.value = ''; render(); search.blur(); }
        });
        render();
    }

    function setupPos(medicines) {
        const search = document.getElementById('medicine-search');
        const results = document.getElementById('product-results');
        const linesNode = document.getElementById('cart-lines');
        const cartEmpty = document.getElementById('cart-empty');
        const tableWrap = document.getElementById('cart-table-wrap');
        const cartJson = document.getElementById('cart-json');
        const paid = document.getElementById('amount-paid');
        const cart = new Map();
        let autoFillPaid = true;
        const formatMoney = (value) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(value);
        const byId = (id) => medicines.find((medicine) => Number(medicine.id) === Number(id));

        const drawResults = () => {
            const term = (search.value || '').trim().toLowerCase();
            const matching = medicines.filter((m) => `${m.medicine_name} ${m.generic_name} ${m.brand_name || ''}`.toLowerCase().includes(term)).slice(0, 30);
            results.replaceChildren();
            matching.forEach((medicine) => {
                const available = Number(medicine.available_stock);
                const row = document.createElement('button');
                row.type = 'button'; row.className = 'product-option'; row.disabled = available < 1;
                const copy = document.createElement('span'); copy.className = 'product-option-copy';
                const name = document.createElement('strong'); name.textContent = medicine.medicine_name;
                const detail = document.createElement('small'); detail.textContent = `${medicine.generic_name}${medicine.dosage_strength ? ` · ${medicine.dosage_strength}` : ''} · ${available} ${medicine.unit} available${Number(medicine.requires_prescription) ? ' · Prescription required' : ''}`;
                copy.append(name, detail);
                const price = document.createElement('strong'); price.className = 'product-option-price'; price.textContent = formatMoney(Number(medicine.selling_price));
                row.append(copy, price); row.addEventListener('click', () => addItem(medicine.id)); results.append(row);
            });
            if (!matching.length) { const empty = document.createElement('div'); empty.className = 'empty-inline'; empty.textContent = 'No medicines match this search.'; results.append(empty); }
        };
        const addItem = (id) => {
            const medicine = byId(id); if (!medicine || Number(medicine.available_stock) < 1) return;
            const current = cart.get(Number(id));
            if (current) current.quantity = Math.min(current.quantity + 1, Number(medicine.available_stock));
            else cart.set(Number(id), { medicine_id: Number(id), quantity: 1 });
            drawCart();
        };
        const drawCart = () => {
            linesNode.replaceChildren();
            let total = 0; let quantityTotal = 0;
            cart.forEach((line, id) => {
                const medicine = byId(id); if (!medicine) return;
                const quantity = Number(line.quantity); const price = Number(medicine.selling_price); const subtotal = quantity * price;
                total += subtotal; quantityTotal += quantity;
                const row = document.createElement('tr');
                const productCell = document.createElement('td'); const bold = document.createElement('strong'); bold.textContent = medicine.medicine_name;
                const small = document.createElement('small'); small.className = 'cell-sub'; small.textContent = `${medicine.generic_name} · ${formatMoney(price)} / ${medicine.unit}`;
                productCell.append(bold, small);
                const qtyCell = document.createElement('td'); const qtyInput = document.createElement('input'); qtyInput.type='number';qtyInput.min='1';qtyInput.max=String(medicine.available_stock);qtyInput.step='1';qtyInput.value=String(quantity);qtyInput.className='cart-quantity';qtyInput.setAttribute('aria-label',`Quantity of ${medicine.medicine_name}`);
                qtyInput.addEventListener('change',()=>{const next=Math.max(1,Math.min(Number(medicine.available_stock),parseInt(qtyInput.value,10)||1));line.quantity=next;drawCart();});qtyCell.append(qtyInput);
                const amountCell=document.createElement('td');amountCell.className='align-right strong';amountCell.textContent=formatMoney(subtotal);
                const removeCell=document.createElement('td');const remove=document.createElement('button');remove.type='button';remove.className='icon-button remove-cart-line';remove.setAttribute('aria-label',`Remove ${medicine.medicine_name}`);remove.textContent='×';remove.addEventListener('click',()=>{cart.delete(id);drawCart();});removeCell.append(remove);
                row.append(productCell,qtyCell,amountCell,removeCell);linesNode.append(row);
            });
            const isEmpty=cart.size===0;cartEmpty.hidden=!isEmpty;tableWrap.hidden=isEmpty;
            document.getElementById('cart-count').textContent=isEmpty?'No items added':`${quantityTotal} ${quantityTotal===1?'item':'items'} in cart`;
            document.getElementById('cart-subtotal').textContent=formatMoney(total);document.getElementById('cart-total').textContent=formatMoney(total);
            if(autoFillPaid)paid.value=total.toFixed(2);
            document.getElementById('cart-change').textContent=formatMoney(Math.max(0,(parseFloat(paid.value)||0)-total));
            document.getElementById('complete-sale').disabled=isEmpty||(parseFloat(paid.value)||0)<total;
            cartJson.value=JSON.stringify(Array.from(cart.values()));
        };
        search.addEventListener('input',drawResults);if(search.value.trim())search.focus();paid.addEventListener('input',()=>{autoFillPaid=false;drawCart();});
        document.getElementById('clear-cart').addEventListener('click',()=>{cart.clear();drawCart();});
        document.getElementById('pos-form').addEventListener('submit',(event)=>{if(cart.size<1){event.preventDefault();return;}for(const [id,line] of cart){const medicine=byId(id);if(!medicine||line.quantity>Number(medicine.available_stock)){event.preventDefault();window.alert('A cart quantity is higher than current stock. Update the cart and try again.');return;}}});
        drawResults();drawCart();
    }

    function setupPrescriptionBuilder() {
        const form=document.getElementById('prescription-form');const medicine=document.getElementById('prescription-medicine');const dosage=document.getElementById('prescription-dosage');const quantity=document.getElementById('prescription-quantity');const list=document.getElementById('prescription-item-list');const hidden=document.getElementById('prescription-items-json');const items=[];
        const render=()=>{list.replaceChildren();if(!items.length){const empty=document.createElement('div');empty.className='empty-inline';empty.textContent='No medicines added yet.';list.append(empty);}items.forEach((item,index)=>{const row=document.createElement('div');row.className='builder-item';const copy=document.createElement('span');copy.className='builder-item-copy';const name=document.createElement('strong');name.textContent=item.name;const directions=document.createElement('small');directions.textContent=`${item.dosage} · ${item.quantity} ${item.unit}`;copy.append(name,directions);const remove=document.createElement('button');remove.type='button';remove.className='button button-small button-quiet-danger';remove.textContent='Remove';remove.addEventListener('click',()=>{items.splice(index,1);render();});row.append(copy,remove);list.append(row);});hidden.value=JSON.stringify(items.map(({medicine_id,dosage,quantity})=>({medicine_id,dosage,quantity})));};
        document.getElementById('add-prescription-item').addEventListener('click',()=>{const option=medicine.selectedOptions[0];const id=parseInt(medicine.value,10);const qty=parseInt(quantity.value,10);const instructions=dosage.value.trim();if(!id||!option||!instructions||!qty||qty<1){window.alert('Choose a medicine and enter its directions and quantity.');return;}if(items.some((item)=>item.medicine_id===id)){window.alert('This medicine is already listed. Remove it first if you need to change its directions.');return;}items.push({medicine_id:id,name:option.dataset.name,unit:option.dataset.unit,dosage:instructions,quantity:qty});medicine.value='';dosage.value='';quantity.value='';render();});
        form.addEventListener('submit',(event)=>{if(!items.length){event.preventDefault();window.alert('Add at least one medicine to the prescription.');return;}render();});render();
    }
})();
