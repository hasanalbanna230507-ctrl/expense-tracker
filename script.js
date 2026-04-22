function showTab(tabId) {
    // Hide all tabs
    const tabs = document.getElementsByClassName('tab-content');
    for(let tab of tabs) {
        tab.classList.remove('active');
    }
    
    // Remove active class from all buttons
    const buttons = document.getElementsByClassName('tab-btn');
    for(let btn of buttons) {
        btn.classList.remove('active');
    }
    
    // Show selected tab
    document.getElementById(tabId).classList.add('active');
    
    // Add active class to clicked button
    event.target.classList.add('active');
    
    // Load report if needed
    if(tabId === 'laporan') {
        filterReport();
    }
}

function filterReport() {
    const month = document.getElementById('monthFilter').value;
    
    fetch(`get_report.php?month=${month}`)
        .then(response => response.json())
        .then(data => {
            displayReport(data);
        })
        .catch(error => console.error('Error:', error));
}

function displayReport(data) {
    const reportDiv = document.getElementById('reportContent');
    
    let html = `
        <div class="report-summary">
            <div class="report-summary-item">
                <h4>Total Pemasukan</h4>
                <p>Rp ${formatNumber(data.total_income)}</p>
            </div>
            <div class="report-summary-item">
                <h4>Total Pengeluaran</h4>
                <p>Rp ${formatNumber(data.total_expense)}</p>
            </div>
            <div class="report-summary-item">
                <h4>Saldo</h4>
                <p style="color: ${data.balance >= 0 ? '#27ae60' : '#e74c3c'}">
                    Rp ${formatNumber(data.balance)}
                </p>
            </div>
            <div class="report-summary-item">
                <h4>Jumlah Transaksi</h4>
                <p>${data.total_transactions}</p>
            </div>
        </div>
        
        <div class="category-breakdown">
            <h3>📊 Breakdown Pengeluaran per Kategori</h3>
            ${generateCategoryBreakdown(data.categories)}
        </div>
        
        <div class="category-breakdown">
            <h3>💰 Breakdown Pemasukan per Kategori</h3>
            ${generateIncomeBreakdown(data.income_categories)}
        </div>
        
        <div class="recent-transactions">
            <h3>📝 Detail Transaksi</h3>
            ${generateTransactionTable(data.transactions)}
        </div>
    `;
    
    reportDiv.innerHTML = html;
}

function generateCategoryBreakdown(categories) {
    let html = '<div class="category-list">';
    const total = Object.values(categories).reduce((a,b) => a + b, 0);
    
    for(let [category, amount] of Object.entries(categories)) {
        const percentage = total > 0 ? (amount / total * 100).toFixed(1) : 0;
        html += `
            <div class="category-item">
                <strong>${category}</strong>
                <span>Rp ${formatNumber(amount)}</span>
                <div class="category-bar">
                    <div class="category-bar-fill" style="width: ${percentage}%">
                        ${percentage}%
                    </div>
                </div>
            </div>
        `;
    }
    
    html += '</div>';
    return html;
}

function generateIncomeBreakdown(categories) {
    let html = '<div class="category-list">';
    const total = Object.values(categories).reduce((a,b) => a + b, 0);
    
    for(let [category, amount] of Object.entries(categories)) {
        const percentage = total > 0 ? (amount / total * 100).toFixed(1) : 0;
        html += `
            <div class="category-item">
                <strong>${category}</strong>
                <span>Rp ${formatNumber(amount)}</span>
                <div class="category-bar">
                    <div class="category-bar-fill" style="width: ${percentage}%; background: linear-gradient(90deg, #27ae60, #2ecc71)">
                        ${percentage}%
                    </div>
                </div>
            </div>
        `;
    }
    
    html += '</div>';
    return html;
}

function generateTransactionTable(transactions) {
    if(transactions.length === 0) {
        return '<p>Tidak ada transaksi</p>';
    }
    
    let html = `
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Deskripsi</th>
                    <th>Kategori</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    for(let trans of transactions) {
        html += `
            <tr>
                <td>${trans.date}</td>
                <td>${trans.description}</td>
                <td>${trans.category}</td>
                <td class="${trans.type}">${trans.type === 'income' ? '📈 Pemasukan' : '📉 Pengeluaran'}</td>
                <td class="${trans.type}">Rp ${formatNumber(trans.amount)}</td>
            </tr>
        `;
    }
    
    html += '</tbody></table>';
    return html;
}

function formatNumber(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

// Load report on page load if needed
if(document.getElementById('laporan')) {
    setTimeout(() => {
        if(document.getElementById('laporan').classList.contains('active')) {
            filterReport();
        }
    }, 100);
}