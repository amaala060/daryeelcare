<?php
// C:\xampp\htdocs\ISRACCARE2\pages\phase3_queue.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DaryeelCare - Phase 3 Triage Queue</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f6f9;
      margin: 0;
      padding: 24px;
      color: #1f2937;
    }
    .container {
      max-width: 960px;
      margin: 0 auto;
      background: #fff;
      padding: 24px;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    }
    h1 { margin-top: 0; font-size: 22px; }
    form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 12px;
      margin-bottom: 20px;
    }
    input, select, button {
      padding: 10px;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      font-size: 14px;
    }
    button {
      background: #0f766e;
      color: #fff;
      border: none;
      cursor: pointer;
      font-weight: bold;
    }
    button:hover { background: #115e59; }
    .btn-danger { background: #dc2626; padding: 6px 10px; font-size: 12px; }
    .btn-danger:hover { background: #b91c1c; }
    .btn-status { background: #2563eb; padding: 6px 10px; font-size: 12px; }
    .btn-status:hover { background: #1d4ed8; }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
    }
    th, td {
      border-bottom: 1px solid #e5e7eb;
      padding: 10px;
      text-align: left;
      font-size: 14px;
    }
    th { background: #f8fafc; }
    .msg {
      margin-bottom: 14px;
      padding: 10px 12px;
      border-radius: 6px;
      display: none;
      font-size: 14px;
    }
    .msg.ok { display: block; background: #dcfce7; color: #166534; }
    .msg.err { display: block; background: #fee2e2; color: #991b1b; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Phase 3: Triage Queue (MySQL)</h1>
    <div id="msg" class="msg"></div>

    <form id="queueForm">
      <input type="number" id="patient_id" name="patient_id" placeholder="Patient ID (e.g. 1)" required>
      <select id="priority" name="priority">
        <option value="Normal">Normal</option>
        <option value="Urgent">Urgent</option>
        <option value="Emergency">Emergency</option>
      </select>
      <input type="text" id="notes" name="notes" placeholder="Chief complaint / notes">
      <button type="submit">Add to Queue</button>
    </form>

    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Patient ID</th>
          <th>Priority</th>
          <th>Status</th>
          <th>Notes</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="queueBody">
        <tr><td colspan="6">Loading...</td></tr>
      </tbody>
    </table>
  </div>

  <script>
    const API_URL = '../api/queue.php';
    const msgBox = document.getElementById('msg');
    const queueBody = document.getElementById('queueBody');
    const queueForm = document.getElementById('queueForm');

    function showMsg(text, isError = false) {
      msgBox.textContent = text;
      msgBox.className = 'msg ' + (isError ? 'err' : 'ok');
    }

    async function loadQueue() {
      try {
        const res = await fetch(API_URL);
        const data = await res.json();
        const rows = Array.isArray(data) ? data : (data.data || []);

        if (!rows.length) {
          queueBody.innerHTML = '<tr><td colspan="6">No patients in queue.</td></tr>';
          return;
        }

        queueBody.innerHTML = rows.map((item, idx) => `
          <tr>
            <td>${idx + 1}</td>
            <td>${escapeHtml(item.patient_id ?? '')}</td>
            <td>${escapeHtml(item.priority ?? 'Normal')}</td>
            <td>${escapeHtml(item.status ?? 'Waiting')}</td>
            <td>${escapeHtml(item.notes ?? item.complaint ?? '')}</td>
            <td>
              <button class="btn-status" onclick="updateStatus(${item.id}, 'In Consultation')">Call</button>
              <button class="btn-danger" onclick="deleteItem(${item.id})">Remove</button>
            </td>
          </tr>
        `).join('');
      } catch (err) {
        queueBody.innerHTML = '<tr><td colspan="6">Failed to load queue.</td></tr>';
        showMsg('Error loading queue: ' + err.message, true);
      }
    }

    queueForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = {
        patient_id: Number(document.getElementById('patient_id').value),
        priority: document.getElementById('priority').value,
        notes: document.getElementById('notes').value.trim(),
        status: 'Waiting'
      };

      try {
        const res = await fetch(API_URL, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || data.error) {
          throw new Error(data.error || 'Could not add to queue');
        }
        queueForm.reset();
        showMsg('Added to MySQL queue.');
        await loadQueue();
      } catch (err) {
        showMsg(err.message, true);
      }
    });

    async function updateStatus(id, status) {
      try {
        const res = await fetch(API_URL, {
          method: 'PUT',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id, status })
        });
        const data = await res.json();
        if (!res.ok || data.error) {
          throw new Error(data.error || 'Update failed');
        }
        showMsg('Status updated.');
        await loadQueue();
      } catch (err) {
        showMsg(err.message, true);
      }
    }

    async function deleteItem(id) {
      try {
        const res = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`, {
          method: 'DELETE'
        });
        const data = await res.json();
        if (!res.ok || data.error) {
          throw new Error(data.error || 'Delete failed');
        }
        showMsg('Removed from queue.');
        await loadQueue();
      } catch (err) {
        showMsg(err.message, true);
      }
    }

    function escapeHtml(str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    loadQueue();
  </script>
</body>
</html>