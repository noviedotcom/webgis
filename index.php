<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal WebGIS Projects</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #EBF0F7;
            --navy: #0F172A;
            --blue: #2563EB;
            --blue-l: #EFF6FF;
            --green: #10B981;
            --green-l: #ECFDF5;
            --text-2: #475569;
            --border: #E2E8F0;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg);
            color: var(--navy);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* ── Header ── */
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        .header h1 {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: 8px;
        }
        .header p {
            color: var(--text-2);
            font-size: 14px;
            font-weight: 500;
        }

        /* ── Grid Container ── */
        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
            width: 100%;
            max-width: 800px;
        }

        /* ── Cards ── */
        .card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 30px 24px;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
            position: relative;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.1);
            border-color: var(--blue);
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: var(--blue);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .card:hover::before {
            opacity: 1;
        }

        /* ── Card Elements ── */
        .icon-wrap {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 20px;
        }

        .c1 .icon-wrap { background: var(--blue-l); color: var(--blue); }
        .c2 .icon-wrap { background: var(--green-l); color: var(--green); }

        .card h2 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .card p {
            font-size: 13px;
            color: var(--text-2);
            line-height: 1.6;
            margin-bottom: 24px;
            flex: 1;
        }

        .btn-go {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 700;
            color: var(--blue);
            padding: 8px 16px;
            background: var(--blue-l);
            border-radius: 8px;
            transition: all 0.2s;
        }

        .c2 .btn-go { color: var(--green); background: var(--green-l); }

        .card:hover .btn-go {
            gap: 12px;
        }

    </style>
</head>
<body>

    <div class="header">
        <h1>GIS Project Portfolio</h1>
        <p>Sistem Informasi Geografis Terintegrasi</p>
    </div>

    <div class="grid-container">
        
        <a href="webgisdatakemiskinan/" class="card c1">
            <div class="icon-wrap">🏘️</div>
            <h2>WebGIS Pemetaan Sosial</h2>
            <p>Sistem pemetaan untuk mendata sebaran warga kurang mampu, rumah ibadah, analisa zona blind-spot, serta manajemen log distribusi donasi dan bantuan sosial.</p>
            <div class="btn-go">Buka Aplikasi</div>
        </a>

        <a href="webgisspbu-parsiltanah/" class="card c2">
            <div class="icon-wrap">⛽</div>
            <h2>WebGIS SPBU & Parsil Tanah</h2>
            <p>Sistem informasi geografis untuk memetakan lokasi jaringan SPBU beserta batas parsil tanah (poligon) untuk manajemen tata ruang dan aset wilayah.</p>
            <div class="btn-go">Buka Aplikasi</div>
        </a>

    </div>

</body>
</html>