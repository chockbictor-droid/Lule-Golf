<?php 
require_once __DIR__ . "/Server/db.php";

// ---------- BEFINTLIGA FRÅGOR ----------

// Totala Intäkter
$incomeResult = $conn->query("
    SELECT SUM(i.price * oi.quantity) AS total_income
    FROM order_items oi
    JOIN inventory i ON oi.product_id = i.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'Godkänd'
");
$totalIncome = $incomeResult->fetch_assoc()['total_income'] ?? 0;

// Lagersaldo
$stockResult = $conn->query("SELECT SUM(stock) AS total_stock FROM inventory");
$totalStock = $stockResult->fetch_assoc()['total_stock'] ?? 0;

// Beställningsstatus
$openOrders = $conn->query("
    SELECT COUNT(*) AS c
    FROM orders
    WHERE status IN ('Ny', 'Pågående')
")->fetch_assoc()['c'];

$doneOrders = $conn->query("
    SELECT COUNT(*) AS c
    FROM orders
    WHERE status = 'Godkänd'
")->fetch_assoc()['c'];

$cancelledOrders = $conn->query("
    SELECT COUNT(*) AS c
    FROM orders
    WHERE status = 'Avbruten'
")->fetch_assoc()['c'];

// Bästsäljare
$bestsellers = $conn->query("
    SELECT i.name AS product_name, SUM(oi.quantity) AS total_sold
    FROM order_items oi
    JOIN inventory i ON oi.product_id = i.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'Godkänd'
    GROUP BY i.name
    ORDER BY total_sold DESC
    LIMIT 5
");

// Toppkunder
$topCustomers = $conn->query("
    SELECT o.customer_name, SUM(i.price * oi.quantity) AS total_spent
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN inventory i ON oi.product_id = i.id
    WHERE o.status = 'Godkänd'
    GROUP BY o.customer_name
    ORDER BY total_spent DESC
    LIMIT 5
");

// Lägst lager
$lowStock = $conn->query("SELECT name, stock FROM inventory ORDER BY stock ASC LIMIT 5");

// Försäljning per månad
$salesData = $conn->query("
    SELECT MONTH(o.created_at) AS month_num, SUM(i.price * oi.quantity) AS income
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN inventory i ON oi.product_id = i.id
    WHERE o.status = 'Godkänd'
    GROUP BY month_num
    ORDER BY month_num ASC
");

// Anteckningar
$notesResult = $conn->query("SELECT * FROM notes ORDER BY created_at DESC LIMIT 3");

// Sätt intäkter per månad (1–12)
$monthlyIncome = array_fill(1, 12, 0);
while ($row = $salesData->fetch_assoc()) {
    $monthlyIncome[intval($row['month_num'])] = $row['income'];
}

$monthNames = [
    1=>"Januari",2=>"Februari",3=>"Mars",4=>"April",5=>"Maj",6=>"Juni",
    7=>"Juli",8=>"Augusti",9=>"September",10=>"Oktober",11=>"November",12=>"December"
];

// För chart
$months = array_values($monthNames);
$incomes = array_values($monthlyIncome);
?>

<!DOCTYPE html>
<html lang="sv">
<head>
  <meta charset="UTF-8">
  <title>Luleå Golfbollar</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/png" href="/img/favicon.png">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
  /* --- Grundlayout --- */
  body {
    margin: 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    background: linear-gradient(160deg, #ffffffff, #5d6df5);
    color: #333;
  }

/* --- Header / Meny --- */
/* --- Fullbredd Header / Meny med rundad botten --- */
.header {
  width: 100%;
  padding: 40px 20px 60px 20px; /* extra padding för bottenkurva */
  background: linear-gradient(135deg, #007aff, #fb08e7ff);
  color: #fff;
  text-align: center;
  position: relative;
  overflow: hidden;
  box-shadow: 0 8px 30px rgba(0,0,0,0.15);
  border-bottom-left-radius: 50% 20px; /* rundad botten vänster */
  border-bottom-right-radius: 50% 20px; /* rundad botten höger */
}

/* Subtila golfbolls-prickar i bakgrunden - 2 lager */
.header::before {
  content: "";
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  pointer-events: none;

  background: 
    radial-gradient(circle, rgba(255,255,255,0.12) 8px, transparent 8px),
    radial-gradient(circle, rgba(255,255,255,0.08) 10px, transparent 10px);

  background-size: 120px 120px, 180px 180px;

  /* CSS-variabler för startposition */
  background-position: var(--layer1-x, 0px) var(--layer1-y, 0px),
                       var(--layer2-x, 50px) var(--layer2-y, 50px);

  animation: floatHeaderLayer1 10s infinite linear,
             floatHeaderLayer2 15s infinite linear;
}

@keyframes floatHeaderLayer1 {
  0%   { background-position: var(--layer1-x, 0px) var(--layer1-y, 0px),
                               var(--layer2-x, 50px) var(--layer2-y, 50px); }
  50%  { background-position: calc(var(--layer1-x, 0px) + 80px) calc(var(--layer1-y, 0px) + 50px),
                               var(--layer2-x, 50px) var(--layer2-y, 50px); }
  100% { background-position: var(--layer1-x, 0px) var(--layer1-y, 0px),
                               var(--layer2-x, 50px) var(--layer2-y, 50px); }
}

@keyframes floatHeaderLayer2 {
  0%   { background-position: var(--layer1-x, 0px) var(--layer1-y, 0px),
                               var(--layer2-x, 50px) var(--layer2-y, 50px); }
  50%  { background-position: var(--layer1-x, 0px) var(--layer1-y, 0px),
                               calc(var(--layer2-x, 50px) - 70px) calc(var(--layer2-y, 50px) + 60px); }
  100% { background-position: var(--layer1-x, 0px) var(--layer1-y, 0px),
                               var(--layer2-x, 50px) var(--layer2-y, 50px); }
}









/* Rubrik */
.header h1 {
  margin: 0;
  font-size: 36px;
  font-weight: 700;
  text-shadow: 0 2px 6px rgba(0,0,0,0.2);
  color: #fff;
}

/* Meny-länkar */
.nav-links {
  margin-top: 15px;
}

.nav-links a {
  display: inline-block;
  margin: 0 12px;
  padding: 12px 26px;
  border-radius: 20px;
  text-decoration: none;
  font-weight: 600;
  color: #fff;
  background: rgba(255,255,255,0.15);
  backdrop-filter: blur(4px);
  transition: 0.25s;
  box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.nav-links a:hover {
  background: rgba(255,255,255,0.3);
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(0,0,0,0.15);
}

/* Responsiv */
@media (max-width: 800px) {
  .header h1 { font-size: 28px; }
  .nav-links a { margin: 5px; padding: 8px 16px; font-size: 14px; }
}


/* --- Hero section --- */
.hero {
  margin: 50px auto;
  padding: 60px 30px;
  max-width: 1000px;
  background: linear-gradient(135deg, #0080ffff, #ee00ffff);
  border-radius: 24px;
  box-shadow: 0 8px 30px rgba(0,0,0,0.1);
  text-align: center;
  color: #fff;
  position: relative;
  overflow: hidden;
}

/* Golfbollar / prickar i hero */
.hero::before {
  content: "";
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  background: 
    radial-gradient(circle, rgba(255,255,255,0.07) 6px, transparent 6px),
    radial-gradient(circle, rgba(255,255,255,0.06) 6px, transparent 6px),
    radial-gradient(circle, rgba(255,255,255,0.05) 5px, transparent 5px),
    radial-gradient(circle, rgba(255,255,255,0.04) 7px, transparent 7px);
  background-size: 100px 100px, 150px 150px, 120px 120px, 200px 200px;
  background-position: 10px 20px, 50px 70px, 80px 30px, 150px 100px;
  pointer-events: none;

  animation: floatDots 30s infinite linear;
}

@keyframes floatDots {
  0% {
    background-position: 10px 20px, 50px 70px, 80px 30px, 150px 100px;
  }
  25% {
    background-position: 40px 50px, 70px 90px, 110px 60px, 200px 150px;
  }
  50% {
    background-position: 70px 80px, 90px 110px, 50px 100px, 100px 180px;
  }
  75% {
    background-position: 30px 40px, 60px 80px, 120px 50px, 180px 120px;
  }
  100% {
    background-position: 10px 20px, 50px 70px, 80px 30px, 150px 100px;
  }
}


  .hero::after {
    content: "⛳";
    font-size: 120px;
    position: absolute;
    top: -30px;
    right: -30px;
    opacity: 0.95;
    transform: rotate(-20deg);
  }

  .hero h2 { font-size: 36px; margin-bottom: 12px; font-weight: 700; }
  .hero p { font-size: 18px; color: #f1f1f1; }

  .content { max-width: 1200px; margin: auto; padding: 40px 20px; }

  /* --- Kort/översikt --- */
  .highlight-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; margin-bottom: 24px; }

  .card {
    background: linear-gradient(145deg, #ffffff, #f0f3f7);
    border-radius: 24px;
    padding: 20px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    text-align: center;
    transition: transform 0.25s, box-shadow 0.25s;
    position: relative;
  }

  .card:hover { transform: translateY(-6px); box-shadow: 0 12px 28px rgba(0,0,0,0.12); }
  .card h3 { margin-top: 0; font-size: 18px; font-weight: 600; color: #444; }
  .value { font-size: 28px; font-weight: bold; margin-top: 12px; }
  .card.blue .value { color: #007aff; }
  .card.green .value { color: #34c759; }
  .card.orange .value { color: #ff9500; }
  .card.red .value { color: #34c759; }

  /* --- Split section --- */
  .split-section { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 40px; }
  .notes { margin-top: 20px; }
  .notes h2 { text-align: center; margin-bottom: 20px; font-size: 22px; font-weight: 600; color: #111; }

  ul { list-style: none; padding: 0; margin: 0; }
  ul li { padding: 10px 0; border-bottom: 1px solid #eee; font-size: 15px; }
  ul li:last-child { border-bottom: none; }
  .low-stock { color: #d70015; font-weight: 600; }

  .orders-table { width: 100%; border-collapse: collapse; margin-top: 16px; background: #fff; border-radius: 12px; overflow: hidden; }
  .orders-table th, .orders-table td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; font-size: 14px; }
  .orders-title { margin-top: 8px; font-weight: 700; color: #333; }

  /* --- Responsiv --- */
  @media (max-width: 900px) {
    .split-section { grid-template-columns: 1fr; }
    .hero { padding: 40px 20px; margin: 24px 10px; }
  }
</style>


</head>
<body>

  <!-- Header -->
  <div class="header">
    <h1>Luleå Golfbollar</h1>
    <div class="nav-links">
      <a href="index.php">Dashboard</a>
      <a href="Server/inventory.php">Lager</a>
      <a href="Server/orders.php">Beställningar</a>
      <a href="Server/bestallningar.php">Kund Register</a>
      <a href="Server/notes.php">Anteckningar</a>

    </div>
  </div>

  <!-- Hero -->
  <div class="hero">
    <h2>Välkommen</h2>
    <p>Hantera lager, beställningar och försäljningar på ett ställe.</p>
  </div>

  <div class="content">
    <!-- Top 5 Bästsäljare -->
    <div class="card" style="margin-bottom:20px;">
      <h3>🔥 Top 5 Bästsäljare</h3>
      <ul id="bestsellersList">
        <?php while($row = $bestsellers->fetch_assoc()): ?>
          <li><?= htmlspecialchars($row['product_name']); ?> (<?= $row['total_sold']; ?> st)</li>
        <?php endwhile; ?>
      </ul>
    </div>

    <!-- Översikt -->
    <div class="highlight-cards">
      <div class="card blue">
        <h3>Totala Intäkter</h3>
        <div id="totalIncome" class="value"><?= number_format($totalIncome, 2, ',', ' '); ?> kr</div>
      </div>
      <div class="card green">
        <h3>Lagersaldo</h3>
        <div id="totalStock" class="value"><?= $totalStock; ?> st</div>
      </div>
      <div class="card orange">
        <h3>Öppna Beställningar</h3>
        <div id="openOrders" class="value"><?= $openOrders; ?></div>
      </div>
      <div class="card red">
        <h3>Avslutade Beställningar</h3>
        <div id="doneOrders" class="value"><?= $doneOrders; ?></div>
      </div>
    </div>

    <!-- Statistik & Lager -->
    <div class="split-section">
      <div>
        <h2>📊 Försäljning</h2>
        <div class="card">
          <canvas id="salesChart"></canvas>
          <div id="ordersPanel" style="display:none;">
            <div class="orders-title" id="ordersTitle"></div>
            <div id="ordersTableContainer"></div>
          </div>
        </div>

        <div class="card" style="margin-top:16px;">
          <h3>Totala intäkter per månad</h3>
          <ul id="monthlyList">
            <?php foreach ($monthNames as $num => $name): ?>
              <li data-month="<?= $num; ?>"><?= $name; ?>: <?= number_format($monthlyIncome[$num], 2, ',', ' '); ?> kr</li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <div>
        <h2>📦 Lager & Kunder</h2>
        <div class="card">
          <h3>Lägst i lager</h3>
          <ul id="lowStockList">
            <?php while($row = $lowStock->fetch_assoc()): ?>
              <li class="<?= $row['stock'] < 10 ? 'low-stock':'' ?>">
                <?= htmlspecialchars($row['name']); ?> - <?= $row['stock']; ?> kvar
              </li>
            <?php endwhile; ?>
          </ul>
        </div>

        <div class="card" style="margin-top:16px;">
          <h3>Toppkunder</h3>
          <ul id="topCustomersList">
            <?php while($row = $topCustomers->fetch_assoc()): ?>
              <li><?= htmlspecialchars($row['customer_name']); ?> - <?= number_format($row['total_spent'], 2, ',', ' '); ?> kr</li>
            <?php endwhile; ?>
          </ul>
        </div>
      </div>
    </div>

    <!-- Anteckningar -->
    <div class="notes">
      <h2>📝 Senaste Anteckningar</h2>
      <div id="notesContainer">
      <?php while($note = $notesResult->fetch_assoc()): ?>
        <div class="card" style="margin-bottom:12px;">
          <h3><?= htmlspecialchars($note['title']); ?></h3>
          <p><?= htmlspecialchars($note['content']); ?></p>
        </div>
      <?php endwhile; ?>
      </div>
    </div>
  </div>

  <!-- Ljud + notis -->
  <audio id="notifSound" src="https://actions.google.com/sounds/v1/alarms/beep_short.ogg" preload="auto"></audio>
  <div id="notification" style="display:none; position: fixed; bottom: 20px; right: 20px; background: #007aff; color: #fff; padding: 15px 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); font-weight: bold; z-index: 9999;"></div>

  <script>
    const months = <?= json_encode($months); ?>;
    const incomes = <?= json_encode($incomes); ?>;

    const ctx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: months,
        datasets: [{
          label: 'Försäljning (kr)',
          data: incomes,
          borderColor: '#007aff',
          backgroundColor: 'rgba(0,122,255,0.12)',
          fill: true,
          tension: 0.3,
          pointRadius: 6,
          pointHoverRadius: 8
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, grid: { color: '#eee' } }, x: { grid: { color: '#eee' } } },
        onClick: (evt, elements) => {
          if (!elements || elements.length === 0) return;
          const index = elements[0].index;
          fetchOrdersForMonth(index+1);
        }
      }
    });

    async function fetchOrdersForMonth(month) {
      const container = document.getElementById('ordersTableContainer');
      const title = document.getElementById('ordersTitle');
      const panel = document.getElementById('ordersPanel');
      panel.style.display = 'block';
      title.textContent = '🔎 Hämtar ordrar för ' + months[month - 1] + '...';
      container.innerHTML = '<p>Hämtar...</p>';

      try {
        const res = await fetch('Server/get_orders.php?month=' + encodeURIComponent(month));
        const json = await res.json();
        if (!Array.isArray(json.orders) || json.orders.length === 0) {
          container.innerHTML = '<p>Inga ordrar hittades.</p>';
          title.textContent = '📭 Inga ordrar för ' + months[month - 1];
          return;
        }

        title.textContent = '📦 Ordrar för ' + months[month - 1] + ' (' + json.orders.length + ')';
        let html = '<table class="orders-table"><thead><tr><th>Order-id</th><th>Kund</th><th>Datum</th><th>Status</th><th>Totalt</th></tr></thead><tbody>';
        json.orders.forEach(o => {
          const dateStr = new Date(o.created_at).toLocaleString('sv-SE', { year:'numeric', month:'short', day:'numeric', hour:'2-digit', minute:'2-digit' });
          html += `<tr><td>${o.id}</td><td>${o.customer_name}</td><td>${dateStr}</td><td>${o.status}</td><td>${Number(o.total).toLocaleString('sv-SE',{minimumFractionDigits:2,maximumFractionDigits:2})} kr</td></tr>`;
        });
        html += '</tbody></table>';
        container.innerHTML = html;
      } catch(e) {
        title.textContent = 'Fel vid hämtning';
        container.innerHTML = '<p>Fel vid hämtning av ordrar.</p>';
      }
    }
  </script>

</body>
</html>
