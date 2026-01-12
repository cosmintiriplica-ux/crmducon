<script type="text/javascript">
        var gk_isXlsx = false;
        var gk_xlsxFileLookup = {};
        var gk_fileData = {};
        function filledCell(cell) {
          return cell !== '' && cell != null;
        }
        function loadFileData(filename) {
        if (gk_isXlsx && gk_xlsxFileLookup[filename]) {
            try {
                var workbook = XLSX.read(gk_fileData[filename], { type: 'base64' });
                var firstSheetName = workbook.SheetNames[0];
                var worksheet = workbook.Sheets[firstSheetName];

                // Convert sheet to JSON to filter blank rows
                var jsonData = XLSX.utils.sheet_to_json(worksheet, { header: 1, blankrows: false, defval: '' });
                // Filter out blank rows (rows where all cells are empty, null, or undefined)
                var filteredData = jsonData.filter(row => row.some(filledCell));

                // Heuristic to find the header row by ignoring rows with fewer filled cells than the next row
                var headerRowIndex = filteredData.findIndex((row, index) =>
                  row.filter(filledCell).length >= filteredData[index + 1]?.filter(filledCell).length
                );
                // Fallback
                if (headerRowIndex === -1 || headerRowIndex > 25) {
                  headerRowIndex = 0;
                }

                // Convert filtered JSON back to CSV
                var csv = XLSX.utils.aoa_to_sheet(filteredData.slice(headerRowIndex)); // Create a new sheet from filtered array of arrays
                csv = XLSX.utils.sheet_to_csv(csv, { header: 1 });
                return csv;
            } catch (e) {
                console.error(e);
                return "";
            }
        }
        return gk_fileData[filename] || "";
        }
        </script><?php // Create Project — Light & Modern Design ?>
<style>
  :root {
    --acc: #3b82f6; /* Culoare accent modernă, albastru clar */
    --bg: #f8fafc; /* Fundal light */
    --text: #1e293b; /* Culoare text principal */
    --border: #e2e8f0; /* Bordură subtilă */
    --card-bg: #ffffff; /* Fundal card curat */
    --shadow: 0 4px 12px rgba(0, 0, 0, 0.05); /* Umbră mai subtilă */
    --hover: #2563eb; /* Culoare hover pentru butoane */
  }

  body {
    background: var(--bg);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: var(--text);
    line-height: 1.5;
  }

  .page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    padding: 0 16px;
  }

  .page-header h1 {
    margin: 0;
    font-size: 1.875rem;
    font-weight: 600;
    color: var(--text);
  }

  .card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 24px;
    box-shadow: var(--shadow);
    margin-bottom: 24px;
  }

  .grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
  }

  @media (max-width: 900px) {
    .grid-2 {
      grid-template-columns: 1fr;
    }
  }

  label {
    display: block;
    font-size: 0.875rem;
    font-weight: 500;
    margin-bottom: 8px;
    color: var(--text);
  }

  input[type="text"],
  input[type="number"],
  textarea {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 0.875rem;
    color: var(--text);
    background: #fff;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
  }

  input:focus,
  textarea:focus {
    outline: none;
    border-color: var(--acc);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
  }

  textarea {
    resize: vertical;
    min-height: 100px;
  }

  .pill-list {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }

  .pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 999px;
    border: 1px solid var(--border);
    background: #f1f5f9;
    color: var(--text);
    cursor: pointer;
    font-size: 0.875rem;
    transition: all 0.2s ease;
  }

  .pill:hover {
    background: #e2e8f0;
  }

  .pill input {
    display: none;
  }

  .pill input:checked + span {
    font-weight: 600;
    color: var(--acc);
  }

  a.btn-acc,
  button.btn-acc {
    background: var(--acc);
    border: 1px solid var(--acc);
    color: #fff;
    padding: 10px 16px;
    border-radius: 8px;
    font-size: 0.875rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.2s ease, transform 0.1s ease;
  }

  a.btn-acc:hover,
  button.btn-acc:hover {
    background: var(--hover);
    transform: translateY(-1px);
  }

  a.secondary,
  button.secondary {
    background: #fff;
    border: 1px solid var(--border);
    color: var(--text);
    padding: 10px 16px;
    border-radius: 8px;
    font-size: 0.875rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.2s ease, transform 0.1s ease;
  }

  a.secondary:hover,
  button.secondary:hover {
    background: #f1f5f9;
    transform: translateY(-1px);
  }

  .muted {
    opacity: 0.6;
    font-size: 0.75rem;
    margin-top: 4px;
    display: block;
  }

  .error-card {
    border-left: 4px solid #ef4444;
    background: #fef2f2;
    color: #b91c1c;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 24px;
  }
</style>

<div class="page-header">
  <h1>Proiect nou</h1>
  <div>
    <a href="/projects" role="button" class="secondary">Înapoi</a>
    <button form="createProjectForm" class="btn-acc">Salvează</button>
  </div>
</div>

<?php if (!empty($error)): ?>
  <article class="error-card">
    <strong>Eroare:</strong> <?= e($error) ?>
  </article>
<?php endif; ?>

<article class="card">
  <form id="createProjectForm" method="post" action="/projects/create">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="grid-2">
      <label>
        Nume proiect *
        <input type="text" name="name" required value="<?= e($payload['name'] ?? '') ?>">
      </label>
      <label>
        Cod proiect
        <input type="text" name="code" value="<?= e($payload['code'] ?? '') ?>">
      </label>
    </div>
    <label>
      Client
      <input type="text" name="client" value="<?= e($payload['client'] ?? '') ?>">
    </label>
    <div class="grid-2">
      <label>
        Data start
        <input type="text" name="start_date" placeholder="zz.ll.aaaa" value="<?= !empty($payload['start_date']) ? date('d.m.Y', strtotime($payload['start_date'])) : '' ?>">
      </label>
      <label>
        Data final
        <input type="text" name="end_date" placeholder="zz.ll.aaaa" value="<?= !empty($payload['end_date']) ? date('d.m.Y', strtotime($payload['end_date'])) : '' ?>">
      </label>
    </div>
    <div class="grid-2">
      <fieldset>
        <legend style="margin-bottom: 8px; font-weight: 500;">Status</legend>
        <?php $opts = ['draft' => 'Draft', 'active' => 'Activ', 'on_hold' => 'Pauză', 'completed' => 'Finalizat', 'cancelled' => 'Anulat']; $sel = $payload['status'] ?? 'draft'; ?>
        <div class="pill-list">
          <?php foreach ($opts as $val => $txt): ?>
            <label class="pill">
              <input type="radio" name="status" value="<?= $val ?>" <?= $sel === $val ? 'checked' : ''; ?>>
              <span><?= $txt ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <label>
        Manager (ID angajat)
        <input type="number" name="manager_id" value="<?= e($payload['manager_id'] ?? '') ?>">
        <small class="muted">Opțional</small>
      </label>
    </div>
    <label>
      Descriere
      <textarea name="description" rows="4"><?= e($payload['description'] ?? '') ?></textarea>
    </label>
    <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 16px;">
      <a href="/projects" role="button" class="secondary">Renunță</a>
      <button type="submit" class="btn-acc">Salvează proiect</button>
    </div>
  </form>
</article>