<?php include 'config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Tracker - Sistem Keuangan Pribadi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>💰 Expense Tracker</h1>
        
        <!-- Navigation -->
        <div class="nav-tabs">
            <button class="tab-btn active" onclick="showTab('dashboard')">Dashboard</button>
            <button class="tab-btn" onclick="showTab('jurnal')">Jurnal Umum</button>
            <button class="tab-btn" onclick="showTab('laporan')">Laporan</button>
            <button class="tab-btn" onclick="showTab('tambah')">Tambah Transaksi</button>
        </div>

        <!-- Dashboard Tab -->
        <div id="dashboard" class="tab-content active">
            <?php
            // Get total income
            $result = mysqli_query($conn, "SELECT SUM(amount) as total FROM transactions WHERE type='income'");
            $total_income = mysqli_fetch_assoc($result)['total'] ?? 0;
            
            // Get total expense
            $result = mysqli_query($conn, "SELECT SUM(amount) as total FROM transactions WHERE type='expense'");
            $total_expense = mysqli_fetch_assoc($result)['total'] ?? 0;
            
            $balance = $total_income - $total_expense;
            
            // Get transaction count for badges
            $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions");
            $total_trans = mysqli_fetch_assoc($result)['total'];
            
            // Get max saving (single transaction)
            $result = mysqli_query($conn, "SELECT MAX(amount) as max_saving FROM transactions WHERE type='income'");
            $max_saving = mysqli_fetch_assoc($result)['max_saving'] ?? 0;
            ?>
            
            <div class="stats-grid">
                <div class="stat-card income">
                    <h3>Total Pemasukan</h3>
                    <p class="amount">Rp <?php echo number_format($total_income, 0, ',', '.'); ?></p>
                </div>
                <div class="stat-card expense">
                    <h3>Total Pengeluaran</h3>
                    <p class="amount">Rp <?php echo number_format($total_expense, 0, ',', '.'); ?></p>
                </div>
                <div class="stat-card balance">
                    <h3>Saldo</h3>
                    <p class="amount <?php echo $balance < 0 ? 'negative' : 'positive'; ?>">
                        Rp <?php echo number_format($balance, 0, ',', '.'); ?>
                    </p>
                </div>
            </div>

            <!-- Badges Section -->
            <div class="badges-section">
                <h2>🏆 Badge Pencapaian</h2>
                <div class="badges-grid">
                    <?php
                    $badges = mysqli_query($conn, "SELECT * FROM badges");
                    while($badge = mysqli_fetch_assoc($badges)):
                        $achieved = false;
                        if($badge['condition_type'] == 'total_transactions' && $total_trans >= $badge['condition_value']) {
                            $achieved = true;
                        } elseif($badge['condition_type'] == 'max_saving' && $max_saving >= $badge['condition_value']) {
                            $achieved = true;
                        }
                    ?>
                    <div class="badge-card <?php echo $achieved ? 'achieved' : 'locked'; ?>">
                        <div class="badge-icon"><?php echo $badge['icon']; ?></div>
                        <h4><?php echo $badge['name']; ?></h4>
                        <?php if(!$achieved): ?>
                            <small>🔒 Belum tercapai</small>
                        <?php else: ?>
                            <small>✅ Tercapai!</small>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="recent-transactions">
                <h2>Transaksi Terbaru</h2>
                <table class="data-table">
                    <thead>
                        <tr><th>Tanggal</th><th>Deskripsi</th><th>Kategori</th><th>Jenis</th><th>Jumlah</th></tr>
                    </thead>
                    <tbody>
                        <?php
                        $recent = mysqli_query($conn, "SELECT * FROM transactions ORDER BY date DESC LIMIT 5");
                        while($row = mysqli_fetch_assoc($recent)):
                        ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($row['date'])); ?></td>
                            <td><?php echo $row['description']; ?></td>
                            <td><?php echo $row['category']; ?></td>
                            <td class="<?php echo $row['type']; ?>"><?php echo $row['type'] == 'income' ? '📈 Pemasukan' : '📉 Pengeluaran'; ?></td>
                            <td class="<?php echo $row['type']; ?>">Rp <?php echo number_format($row['amount'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Jurnal Umum Tab -->
        <div id="jurnal" class="tab-content">
            <h2>📒 Jurnal Umum</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Tanggal</th><th>Deskripsi</th><th>Kategori</th><th>Debit</th><th>Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $transactions = mysqli_query($conn, "SELECT * FROM transactions ORDER BY date DESC");
                    $no = 1;
                    while($trans = mysqli_fetch_assoc($transactions)):
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($trans['date'])); ?></td>
                        <td><?php echo $trans['description']; ?></td>
                        <td><?php echo $trans['category']; ?></td>
                        <?php if($trans['type'] == 'income'): ?>
                            <td class="debit">Rp <?php echo number_format($trans['amount'], 0, ',', '.'); ?></td>
                            <td>-</td>
                        <?php else: ?>
                            <td>-</td>
                            <td class="credit">Rp <?php echo number_format($trans['amount'], 0, ',', '.'); ?></td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Laporan Tab -->
        <div id="laporan" class="tab-content">
            <h2>📊 Laporan Keuangan</h2>
            
            <div class="report-filters">
                <label>Filter Bulan: 
                    <select id="monthFilter" onchange="filterReport()">
                        <option value="all">Semua</option>
                        <?php
                        for($m = 1; $m <= 12; $m++):
                            $month_name = date('F', mktime(0,0,0,$m,1));
                        ?>
                        <option value="<?php echo $m; ?>"><?php echo $month_name; ?></option>
                        <?php endfor; ?>
                    </select>
                </label>
            </div>

            <div id="reportContent">
                <!-- Report content loaded via JavaScript -->
            </div>
        </div>

        <!-- Tambah Transaksi Tab -->
        <div id="tambah" class="tab-content">
            <h2>➕ Tambah Transaksi</h2>
            
            <?php
            if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
                $date = $_POST['date'];
                $description = mysqli_real_escape_string($conn, $_POST['description']);
                $category = mysqli_real_escape_string($conn, $_POST['category']);
                $type = $_POST['type'];
                $amount = $_POST['amount'];
                
                $query = "INSERT INTO transactions (date, description, category, type, amount) 
                          VALUES ('$date', '$description', '$category', '$type', $amount)";
                
                if(mysqli_query($conn, $query)) {
                    echo "<div class='alert success'>✅ Transaksi berhasil ditambahkan!</div>";
                    echo "<script>setTimeout(() => location.reload(), 1500);</script>";
                } else {
                    echo "<div class='alert error'>❌ Gagal menambahkan transaksi: " . mysqli_error($conn) . "</div>";
                }
            }
            ?>
            
            <form method="POST" class="transaction-form">
                <div class="form-group">
                    <label>Tanggal:</label>
                    <input type="date" name="date" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi:</label>
                    <textarea name="description" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Kategori:</label>
                    <select name="category" required>
                        <option value="Makanan">🍔 Makanan</option>
                        <option value="Transportasi">🚗 Transportasi</option>
                        <option value="Belanja">🛍️ Belanja</option>
                        <option value="Tagihan">📄 Tagihan</option>
                        <option value="Hiburan">🎬 Hiburan</option>
                        <option value="Kesehatan">🏥 Kesehatan</option>
                        <option value="Gaji">💼 Gaji</option>
                        <option value="Lainnya">📌 Lainnya</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Jenis:</label>
                    <select name="type" required>
                        <option value="income">💰 Pemasukan</option>
                        <option value="expense">💸 Pengeluaran</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Jumlah (Rp):</label>
                    <input type="number" name="amount" min="0" step="1000" required>
                </div>
                
                <button type="submit" name="submit" class="btn-submit">Simpan Transaksi</button>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>