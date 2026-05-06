<?php
session_start();
require_once 'db_connect.php';
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}
$role = $_SESSION['role'];
$department = $_SESSION['department'] ?? '';
$username = $_SESSION['username'] ?? 'User';
$currentDateTime = date('M d, Y, h:i:s A');
$currentPage = basename($_SERVER['PHP_SELF']);
// Determine display role and dashboard link for sidebar
$displayRole = '';
$chipIcon = 'fa-user';
$dashboardLink = '';
$dashboardName = '';
if ($role === 'super_admin') {
    $displayRole = 'SUPER ADMIN';
    $chipIcon = 'fa-crown';
    $dashboardLink = 'super_admin_dashboard.php';
    $dashboardName = 'Super Admin Dashboard';
} elseif ($role === 'admin' || ($role === 'user' && $department === 'Admin')) {
    $displayRole = 'ADMIN';
    $chipIcon = 'fa-shield-alt';
    $dashboardLink = 'admin_dashboard.php';
    $dashboardName = 'Admin Dashboard';
} elseif ($role === 'hr' || ($role === 'user' && $department === 'HR')) {
    $displayRole = 'HR';
    $chipIcon = 'fa-users';
    $dashboardLink = 'hr_dashboard.php';
    $dashboardName = 'HR Dashboard';
} else {
    $displayRole = strtoupper($role);
    $dashboardLink = 'user_dashboard.php';
    $dashboardName = 'User Dashboard';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Monitoring - CIANAN</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <style>
  /* ========== ALL EXISTING STYLES (unchanged) ========== */
*  {
  margin:0;
  padding:0;
  box-sizing:border-box;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
}
body  {
  background-color: #f5f7fa;
  overflow-x: hidden;
}
#system-container  {
  display: flex;
  min-height: 100vh;
}
.sidebar  {
  width: 260px;
  background-color: #0A0F1E;
  color: white;
  display: flex;
  flex-direction: column;
  padding: 20px 0;
  box-shadow: 2px 0 10px rgba(0,0,0,0.1);
  transition: width 0.3s ease;
  overflow: hidden;
  white-space: nowrap;
}
.sidebar.collapsed  {
  width: 70px;
}
.logo-container  {
  text-align: center;
  margin-bottom: 20px;
  padding: 0 20px;
}
.sidebar.collapsed .logo-container  {
  padding: 0;
}
.logo-full  {
  max-width: 150px;
  height: auto;
  filter: drop-shadow(0 0 4px rgba(255,255,255,0.3));
  border: 1px solid rgba(255,255,255,0.2);
  border-radius: 4px;
  padding: 5px;
  background: rgba(0,0,0,0.2);
  display: block;
  margin: 0 auto;
}
.logo-mini  {
  max-width: 40px;
  height: auto;
  display: none;
  margin: 0 auto;
}
.sidebar.collapsed .logo-full  {
  display: none;
}
.sidebar.collapsed .logo-mini  {
  display: block;
}
.user-info  {
  text-align: center;
  padding: 0 20px 15px;
  border-bottom: 1px solid rgba(255,255,255,0.1);
}
.sidebar.collapsed .user-info  {
  padding: 0 5px 15px;
}
.admin-chip  {
  background: #FFD103;
  color: #1E326D;
  padding: 3px 12px;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.sidebar.collapsed .admin-chip .chip-text, .sidebar.collapsed .username  {
  display: none;
}
.sidebar.collapsed .admin-chip  {
  padding: 5px;
  justify-content: center;
}
.username  {
  font-size: 0.75rem;
  color: #94a3b8;
  margin-top: 5px;
}
.nav-item  {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 24px;
  color: #ffffff;
  text-decoration: none;
  transition: all 0.3s;
  font-size: 15px;
  border-left: 4px solid transparent;
  cursor: pointer;
}
.sidebar.collapsed .nav-item  {
  padding: 14px 0;
  justify-content: center;
  gap: 0;
}
.sidebar.collapsed .nav-item i  {
  font-size: 20px;
  margin: 0;
}
.sidebar.collapsed .nav-item span  {
  display: none;
}
.nav-item i  {
  width: 20px;
  font-size: 16px;
  text-align: center;
}
.nav-item:hover {
  background:rgba(255,255,255,.08);
  color:#fff;
  border-left-color:#fff;
}
.nav-item.active {
  background:rgba(255,255,255,.12);
  color:#fff;
  border-left-color:#fff;
}
.nav-item:last-child  {
  margin-top: auto;
  border-top: 1px solid rgba(255,255,255,0.1);
}
.main-content  {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
header  {
  background: white;
  padding: 15px 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}
.header-left  {
  display: flex;
  align-items: center;
  gap: 15px;
}
#sidebar-toggle  {
  background: none;
  border: none;
  font-size: 20px;
  color: #1E326D;
  cursor: pointer;
  padding: 5px 10px;
  border-radius: 5px;
}
#sidebar-toggle:hover  {
  background: #f0f2f5;
}
#module-title  {
  font-size: 1.3rem;
  font-weight: 600;
  color: #1E326D;
}
#current-time  {
  font-size: 1rem;
  color: #1E326D;
  font-weight: 500;
  background: #f0f2f5;
  padding: 8px 16px;
  border-radius: 30px;
}
.content-area  {
  padding: 30px;
  overflow-y: auto;
  flex: 1;
}
  /* ATTENDANCE MODULE STYLES */
.att-header-bar  {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  flex-wrap: wrap;
  gap: 12px;
}
.att-controls  {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.att-month-selector  {
  display: flex;
  align-items: center;
  gap: 8px;
  background: white;
  border-radius: 30px;
  padding: 6px 16px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.08);
  border: 1px solid #e2e8f0;
}
.att-month-selector select  {
  border: none;
  outline: none;
  font-size: 0.85rem;
  font-weight: 600;
  color: #1E326D;
  background: transparent;
  cursor: pointer;
}
.att-year-selector  {
  display: flex;
  align-items: center;
  gap: 8px;
  background: white;
  border-radius: 30px;
  padding: 6px 16px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.08);
  border: 1px solid #e2e8f0;
}
.att-year-selector input  {
  border: none;
  outline: none;
  font-size: 0.85rem;
  font-weight: 600;
  color: #1E326D;
  background: transparent;
  width: 55px;
  text-align: center;
}
.att-range-buttons  {
  display: flex;
  gap: 5px;
}
.att-range-btn  {
  padding: 6px 14px;
  border: 1px solid #e2e8f0;
  border-radius: 30px;
  background: white;
  color: #1E326D;
  font-weight: 600;
  font-size: 0.8rem;
  cursor: pointer;
  transition: 0.2s;
}
.att-range-btn.active  {
  background: #1E326D;
  color: white;
  border-color: #1E326D;
}
.att-summary-cards  {
  display: grid;
  grid-template-columns: repeat(5,1fr);
  gap: 14px;
  margin-bottom: 22px;
}
.att-sum-card  {
  background: white;
  border-radius: 14px;
  padding: 16px 14px;
  box-shadow: 0 3px 10px rgba(0,0,0,0.06);
  display: flex;
  flex-direction: column;
  gap: 4px;
  border-top: 3px solid #FFD103;
}
.att-sum-card.present   {
  border-top-color: #22c55e;
}
.att-sum-card.absent    {
  border-top-color: #ef4444;
}
.att-sum-card.late      {
  border-top-color: #f97316;
}
.att-sum-card.undertime {
  border-top-color: #a855f7;
}
.att-sum-card.days      {
  border-top-color: #0ea5e9;
}
.att-sum-label  {
  font-size: 0.7rem;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  font-weight: 600;
}
.att-sum-val    {
  font-size: 1.6rem;
  font-weight: 800;
  color: #1E326D;
  line-height: 1;
}
.att-sum-sub    {
  font-size: 0.68rem;
  color: #94a3b8;
}
.att-table-wrapper  {
  background: white;
  border-radius: 16px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.06);
  overflow: hidden;
}
.att-table-hdr  {
  background: linear-gradient(135deg, #1E326D 0%, #2d4a9e 100%);
  padding: 16px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
}
.att-table-hdr h3  {
  color: #FFD103;
  font-size: 1rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 8px;
}
.att-table-hdr-right  {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.att-search  {
  padding: 7px 14px;
  border: none;
  border-radius: 20px;
  font-size: 0.8rem;
  outline: none;
  width: 180px;
  background: rgba(255,255,255,0.15);
  color: white;
}
.att-search::placeholder  {
  color: rgba(255,255,255,0.6);
}
.att-search:focus  {
  background: rgba(255,255,255,0.25);
}
.att-scroll-wrap  {
  overflow-x: auto;
  max-height: 520px;
  overflow-y: auto;
}
.att-grid-table  {
  border-collapse: collapse;
  font-size: 0.75rem;
  min-width: 900px;
  width: 100%;
}
.att-grid-table thead th  {
  position: sticky;
  top: 0;
  z-index: 10;
  background: #1E326D;
  color: white;
  padding: 9px 6px;
  text-align: center;
  font-size: 0.7rem;
  font-weight: 600;
  white-space: nowrap;
  border: 1px solid rgba(255,255,255,0.15);
}
.att-grid-table thead th.att-col-fixed  {
  left: 0;
  z-index: 20;
  text-align: left;
  padding-left: 12px;
  min-width: 50px;
}
.att-grid-table thead th.att-col-name      {
  left: 50px;
  z-index: 20;
  min-width: 160px;
  text-align: left;
}
.att-grid-table thead th.att-col-position  {
  left: 210px;
  z-index: 20;
  min-width: 130px;
  text-align: left;
}
.att-grid-table thead th.att-col-dept      {
  left: 340px;
  z-index: 20;
  min-width: 110px;
  text-align: left;
}
.att-grid-table tbody td  {
  padding: 7px 6px;
  text-align: center;
  border: 1px solid #e2e8f0;
  vertical-align: middle;
}
.att-grid-table tbody td.att-col-fixed  {
  position: sticky;
  left: 0;
  background: #f8fafc;
  z-index: 5;
  font-weight: 700;
  color: #1E326D;
  text-align: left;
  padding-left: 12px;
}
.att-grid-table tbody td.att-col-name      {
  position: sticky;
  left: 50px;
  background: #f8fafc;
  z-index: 5;
  text-align: left;
  font-weight: 600;
  white-space: nowrap;
}
.att-grid-table tbody td.att-col-position  {
  position: sticky;
  left: 210px;
  background: #f8fafc;
  z-index: 5;
  text-align: left;
  font-size: 0.72rem;
}
.att-grid-table tbody td.att-col-dept      {
  position: sticky;
  left: 340px;
  background: #f8fafc;
  z-index: 5;
  text-align: left;
  font-size: 0.72rem;
}
.att-grid-table tbody tr:hover td  {
  background: #f0f7ff;
}
  .att-grid-table tbody tr:hover td.att-col-fixed,
  .att-grid-table tbody tr:hover td.att-col-name,
  .att-grid-table tbody tr:hover td.att-col-position,
.att-grid-table tbody tr:hover td.att-col-dept  {
  background: #e0f0ff;
}
  /* Row styling for inactive statuses */
.att-grid-table tbody tr.inactive-row  {
  background: #f9f9f9;
  opacity: 0.75;
}
.att-grid-table tbody tr.inactive-row:hover  {
  background: #f0f0f0;
  opacity: 0.9;
}
.att-day-head  {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1px;
}
.att-day-num   {
  font-size: 0.75rem;
  font-weight: 700;
}
.att-day-lbl   {
  font-size: 0.6rem;
  opacity: 0.7;
}
.att-cell-p    {
  background: #dcfce7;
  color: #166534;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-a    {
  background: #fee2e2;
  color: #991b1b;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-l    {
  background: #fff7ed;
  color: #9a3412;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-u    {
  background: #f3e8ff;
  color: #7c3aed;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-rd   {
  background: #e0f2fe;
  color: #0369a1;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-hd   {
  background: #ede9fe;
  color: #5b21b6;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-ol   {
  background: #cffafe;
  color: #0891b2;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-hl   {
  background: #fef9c3;
  color: #854d0e;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-h    {
  background: #fef08a;
  color: #854d0e;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-sn   {
  background: #fed7aa;
  color: #9a3412;
  border-radius: 4px;
  padding: 2px 4px;
  font-weight: 700;
  font-size: 0.68rem;
  display: inline-block;
  min-width: 28px;
}
.att-cell-wk   {
  background: #f1f5f9;
  color: #94a3b8;
  border-radius: 4px;
  padding: 2px 2px;
  font-size: 0.64rem;
  display: inline-block;
  min-width: 28px;
}
.att-sum-col    {
  font-weight: 700;
  font-size: 0.78rem;
}
.att-pct-badge  {
  padding: 3px 7px;
  border-radius: 20px;
  font-weight: 800;
  font-size: 0.7rem;
  display: inline-block;
}
.att-pct-hi     {
  background: #dcfce7;
  color: #166534;
}
.att-pct-md     {
  background: #fff7ed;
  color: #9a3412;
}
.att-pct-lo     {
  background: #fee2e2;
  color: #991b1b;
}
.att-remarks-cell  {
  font-size: 0.68rem;
  color: #475569;
  max-width: 140px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.att-legend  {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  padding: 12px 18px;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
}
.att-legend-item  {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 0.72rem;
  color: #475569;
}
.att-grid-table thead th.att-weekend  {
  background: #374151;
}
.att-dept-filter  {
  padding: 6px 14px;
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  font-size: 0.8rem;
  outline: none;
  background: white;
  color: #1E326D;
}
.att-position-filter  {
  padding: 6px 14px;
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  font-size: 0.8rem;
  outline: none;
  background: white;
  color: #1E326D;
}
.att-multi-select {
  position: relative;
  display: inline-block;
}
.att-multi-select-btn {
  padding: 6px 14px;
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  font-size: 0.8rem;
  background: white;
  color: #1E326D;
  cursor: pointer;
  min-width: 150px;
  text-align: left;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.att-multi-select-btn:hover {
  border-color: #1E326D;
}
.att-multi-select-btn i {
  margin-left: 8px;
  font-size: 0.7rem;
}
.att-multi-select-dropdown {
  display: none;
  position: absolute;
  top: 100%;
  left: 0;
  z-index: 100;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
  min-width: 180px;
  max-height: 250px;
  overflow-y: auto;
  margin-top: 5px;
  padding: 8px 0;
}
.att-multi-select.open .att-multi-select-dropdown {
  display: block;
}
.att-multi-select-item {
  padding: 8px 14px;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.8rem;
}
.att-multi-select-item:hover {
  background: #f0f7ff;
}
.att-multi-select-item input {
  width: 16px;
  height: 16px;
  cursor: pointer;
}
.att-multi-select-item.selected {
  background: #e0f0ff;
  color: #1E326D;
}
.att-empty  {
  padding: 60px 30px;
  text-align: center;
  color: #94a3b8;
}
.att-empty i  {
  font-size: 3rem;
  margin-bottom: 12px;
  display: block;
}
.att-pagination  {
  display: flex;
  justify-content: center;
  gap: 8px;
  margin: 15px 0 5px;
  padding: 8px 0;
}
.att-page-btn  {
  padding: 6px 14px;
  border: 1px solid #e2e8f0;
  border-radius: 30px;
  background: white;
  color: #1E326D;
  font-weight: 600;
  font-size: 0.8rem;
  cursor: pointer;
  transition: 0.2s;
}
.att-page-btn:hover  {
  background: #1E326D;
  color: white;
  border-color: #1E326D;
}
.att-page-btn.disabled  {
  opacity: 0.5;
  pointer-events: none;
}
.time-select-row  {
  display: flex;
  gap: 6px;
  margin-bottom: 15px;
  flex-wrap: wrap;
}
.time-select-row select  {
  padding: 8px;
  border: 2px solid #e1e1e1;
  border-radius: 10px;
  font-size: 0.85rem;
  outline: none;
  flex: 1;
  min-width: 60px;
}
.time-select-row select:focus  {
  border-color: #1E326D;
}
.time-select-row .ampm-select  {
  flex: 0.6;
  min-width: 70px;
}
.time-select-row .separator  {
  align-self: center;
  font-weight: bold;
}
.modal-overlay  {
  display: none;
  position: fixed;
  inset:0;
  background: rgba(0,0,0,0.5);
  justify-content: center;
  align-items: center;
  z-index: 1000;
}
.modal-box  {
  background: white;
  border-radius: 20px;
  width: 90%;
  max-width: 600px;
  padding: 30px;
  box-shadow: 0 20px 40px rgba(0,0,0,0.2);
  max-height: 90vh;
  overflow-y: auto;
}
.modal-header  {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}
.modal-header h3  {
  color: #1E326D;
}
.modal-header i  {
  cursor: pointer;
  color: #666;
}
.modal-footer  {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
}
.btn  {
  padding: 10px 20px;
  border: none;
  border-radius: 30px;
  cursor: pointer;
  font-weight: 600;
  font-size: 0.85rem;
  transition: 0.2s;
}
.btn-blue  {
  background: #1E326D;
  color: white;
}
.btn-blue:hover  {
  background: #FFD103;
  color: #1E326D;
}
.btn-outline  {
  background: transparent;
  border: 1px solid #1E326D;
  color: #1E326D;
}
.btn-outline:hover  {
  background: #1E326D;
  color: white;
}
.form-group  {
  margin-bottom: 15px;
}
.form-group label  {
  display: block;
  margin-bottom: 5px;
  color: #555;
  font-weight: 500;
  font-size: 0.85rem;
}
.form-group input, .form-group select  {
  width: 100%;
  padding: 10px;
  border: 2px solid #e1e1e1;
  border-radius: 10px;
  outline: none;
}
.export-buttons  {
  display: flex;
  gap: 5px;
}
.export-btn  {
  padding: 5px 12px;
  border-radius: 20px;
  border: none;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  background: #10b981;
  color: white;
}
.export-btn.pdf  {
  background: #ef4444;
}
  /* New action buttons for per‑employee */
.act-btn  {
  padding: 4px 8px;
  border: none;
  border-radius: 5px;
  cursor: pointer;
  font-size: 0.7rem;
  transition: 0.2s;
  margin: 0 2px;
}
.act-btn.act-ed  {
  background: #3b82f6;
  color: white;
}
.act-btn.act-ed:hover  {
  background: #2563eb;
}
.act-btn.act-del  {
  background: #ef4444;
  color: white;
}
.act-btn.act-del:hover  {
  background: #dc2626;
}
.act-btn.act-print  {
  background: #10b981;
  color: white;
}
.act-btn.act-print:hover  {
  background: #059669;
}
.act-btn.act-excel  {
  background: #f97316;
  color: white;
}
.act-btn.act-excel:hover  {
  background: #ea580c;
}
  /* Perfect board checkmark style */
.perfect-check  {
  color: #22c55e;
  font-size: 1.2rem;
}
  </style>
</head>
<body>
<div id="system-container">
    <!-- Sidebar (same as other pages) -->
    <div class="sidebar" id="sidebar">
        <div class="logo-container"><img src="image.png" class="logo-full" alt="CIANAN"><img src="image.png" class="logo-mini" alt="CN"></div>
        <div class="user-info"><span class="admin-chip"><i class="fas <?php echo $chipIcon; ?>"></i><span class="chip-text"><?php echo $displayRole; ?></span></span><div class="username"><?php echo htmlspecialchars($username); ?></div></div>
        <?php if ($role === 'super_admin'): ?>
            <a class="nav-item <?php echo $currentPage=='super_admin_dashboard.php'?'active':''; ?>" href="super_admin_dashboard.php"><i class="fas fa-tachometer-alt"></i><span>Super Admin Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='admin_dashboard.php'?'active':''; ?>" href="admin_dashboard.php"><i class="fas fa-warehouse"></i><span>Admin Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='hr_dashboard.php'?'active':''; ?>" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i><span>HR Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i><span>Recruitment Board</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i><span>Manage Applicants</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i><span>Manage Deployment</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i><span>Manage Unqualified</span></a>
            <a class="nav-item <?php echo $currentPage=='attendance_monitoring.php'?'active':''; ?>" href="attendance_monitoring.php"><i class="fas fa-calendar-check"></i><span>Attendance Monitoring</span></a>
            <a class="nav-item <?php echo $currentPage=='offenses.php'?'active':''; ?>" href="offenses.php"><i class="fas fa-gavel"></i><span>Employee Offenses</span></a>
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        <?php elseif ($role === 'hr' || ($role === 'user' && $department === 'HR')): ?>
            <a class="nav-item <?php echo $currentPage=='hr_dashboard.php'?'active':''; ?>" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i><span>HR Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i><span>Recruitment Board</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i><span>Manage Applicants</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i><span>Manage Deployment</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i><span>Manage Unqualified</span></a>
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        <?php else: ?>
            <a class="nav-item <?php echo $currentPage=='admin_dashboard.php'?'active':''; ?>" href="admin_dashboard.php" id="nav-stock"><i class="fas fa-warehouse"></i><span>Admin Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='attendance_monitoring.php'?'active':''; ?>" href="attendance_monitoring.php"><i class="fas fa-calendar-check"></i><span>Attendance Monitoring</span></a>
            <a class="nav-item <?php echo $currentPage=='offenses.php'?'active':''; ?>" href="offenses.php"><i class="fas fa-gavel"></i><span>Employee Offenses</span></a>
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        <?php endif; ?>
        <a class="nav-item" style="margin-top:auto;" href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header>
            <div class="header-left">
                <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h2 id="module-title">Attendance Monitoring</h2>
            </div>
            <div id="current-time"><?php echo $currentDateTime; ?></div>
        </header>

        <div class="content-area">
            <!-- Attendance Module -->
            <div id="att-module">
                <!-- Top bar with updated buttons -->
                <div class="att-header-bar">
                    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                        <div class="att-month-selector">
                            <i class="fas fa-calendar" style="color:#1E326D;"></i>
                            <select id="att-month" onchange="attMonthChange()">
                                <option value="1">JANUARY</option><option value="2">FEBRUARY</option><option value="3">MARCH</option>
                                <option value="4">APRIL</option><option value="5">MAY</option><option value="6">JUNE</option>
                                <option value="7">JULY</option><option value="8">AUGUST</option><option value="9">SEPTEMBER</option>
                                <option value="10">OCTOBER</option><option value="11">NOVEMBER</option><option value="12">DECEMBER</option>
                            </select>
                        </div>
                        <div class="att-year-selector">
                            <i class="fas fa-calendar-alt" style="color:#1E326D;"></i>
                            <span>YEAR</span>
                            <input type="number" id="att-year" value="2026" min="2020" max="2099" onchange="attMonthChange()">
                        </div>
                        <div class="att-multi-select" id="dept-multi-select">
                            <button class="att-multi-select-btn" onclick="toggleMultiSelect('dept')">
                                <span id="dept-filter-label">All Departments</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="att-multi-select-dropdown" id="dept-dropdown"></div>
                        </div>
                        <div class="att-multi-select" id="position-multi-select">
                            <button class="att-multi-select-btn" onclick="toggleMultiSelect('position')">
                                <span id="position-filter-label">All Positions</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="att-multi-select-dropdown" id="position-dropdown"></div>
                        </div>
                        <div class="att-range-buttons" id="dayRangeButtons" style="display: flex;">
                            <button class="att-range-btn active" id="range1" onclick="setDayRange(1)">Days 1-15</button>
                            <button class="att-range-btn" id="range2" onclick="setDayRange(2)">Days 16-31</button>
                        </div>
                        <!-- Perfect Attendance toggle button (renamed) -->
                        <button class="att-range-btn" id="perfect-board-btn" onclick="togglePerfectBoard()"><i class="fas fa-star"></i> Perfect Attendance</button>
                        <!-- Back button (hidden by default) -->
                        <button class="att-range-btn" id="back-to-normal-btn" onclick="togglePerfectBoard()" style="display: none;"><i class="fas fa-arrow-left"></i> Back to Attendance Monitoring</button>
                    </div>
                    <div class="att-controls">
                        <div class="export-buttons">
                            <button class="export-btn" onclick="attExportExcel()"><i class="fas fa-file-excel"></i> Excel</button>
                            <button class="export-btn pdf" onclick="attExportPDF()"><i class="fas fa-file-pdf"></i> PDF</button>
                        </div>
                        <!-- Print/Export range selector -->
                        <div style="display:flex; align-items:center; gap:10px; margin-left:10px;">
                            <label style="font-size:0.8rem;"><input type="radio" name="exportRange" value="first" checked> 1st Half</label>
                            <label style="font-size:0.8rem;"><input type="radio" name="exportRange" value="second"> 2nd Half</label>
                            <label style="font-size:0.8rem;"><input type="radio" name="exportRange" value="full"> Full Month</label>
                        </div>
                        <button class="btn btn-blue" onclick="attOpenAddEmployee()"><i class="fas fa-user-plus"></i> Add Employee</button>
                    </div>
                </div>

                <!-- Summary cards -->
                <div class="att-summary-cards" id="att-summary-cards">
                    <div class="att-sum-card days"><span class="att-sum-label">Total Employees</span><span class="att-sum-val" id="att-s-total">0</span><span class="att-sum-sub">in roster</span></div>
                    <div class="att-sum-card present"><span class="att-sum-label">Avg Present Days</span><span class="att-sum-val" id="att-s-present">0</span><span class="att-sum-sub">this month</span></div>
                    <div class="att-sum-card absent"><span class="att-sum-label">Avg Absent Days</span><span class="att-sum-val" id="att-s-absent">0</span><span class="att-sum-sub">this month</span></div>
                    <div class="att-sum-card late"><span class="att-sum-label">Total Late</span><span class="att-sum-val" id="att-s-late">0</span><span class="att-sum-sub">instances</span></div>
                    <div class="att-sum-card undertime"><span class="att-sum-label">Total Undertime</span><span class="att-sum-val" id="att-s-undertime">0</span><span class="att-sum-sub">instances</span></div>
                </div>

                <!-- Attendance table -->
                <div class="att-table-wrapper">
                    <div class="att-table-hdr">
                        <h3><i class="fas fa-calendar-check"></i> <span id="att-hdr-title">ATTENDANCE REPORT</span> <span id="att-hdr-period" style="color:white;">JANUARY 2026</span></h3>
                        <div class="att-table-hdr-right">
                            <input type="text" id="att-search" class="att-search" placeholder="🔍 Search employee..." oninput="applyFilters()">
                        </div>
                    </div>
                    <div class="att-scroll-wrap">
                        <table class="att-grid-table" id="att-grid-table">
                            <thead id="att-thead"></thead>
                            <tbody id="att-tbody"></tbody>
                         </table>
                    </div>
                    <div id="att-pagination" class="att-pagination"></div>
                    <div class="att-legend" id="att-legend">
                        <div class="att-legend-item"><span class="att-cell-p">P</span> Present</div>
                        <div class="att-legend-item"><span class="att-cell-a">A</span> Absent</div>
                        <div class="att-legend-item"><span class="att-cell-l">L</span> Late</div>
                        <div class="att-legend-item"><span class="att-cell-u">U</span> Undertime</div>
                        <div class="att-legend-item"><span class="att-cell-rd">RD</span> Rest Day</div>
                        <div class="att-legend-item"><span class="att-cell-hd">HD</span> Half Day</div>
                        <div class="att-legend-item"><span class="att-cell-ol">OL</span> On Leave</div>
                        <div class="att-legend-item"><span class="att-cell-hl">HL</span> Half Day Leave</div>
                        <div class="att-legend-item"><span class="att-cell-h">H</span> Holiday</div>
                        <div class="att-legend-item"><span class="att-cell-sn">SN</span> Special Non-working</div>
                        <div class="att-legend-item"><span class="att-cell-wk">—</span> Weekend</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Employee Modal -->
<div class="modal-overlay" id="attEmpModal">
    <div class="modal-box">
        <div class="modal-header"><h3 id="attEmpModalTitle">Add Employee</h3><i class="fas fa-times" onclick="closeModal('attEmpModal')"></i></div>
        <div class="modal-body">
            <input type="hidden" id="att-emp-edit-id">
            <div class="form-group"><label>Employee ID *</label><input type="text" id="att-emp-id" placeholder="e.g., 7520301"></div>
            <div class="form-group"><label>Full Name *</label><input type="text" id="att-emp-name" placeholder="Last Name, First Name"></div>
            <div class="form-group"><label>Department *</label><input type="text" id="att-emp-dept" list="att-dept-list" placeholder="e.g., SB_PROD"></div>
            <datalist id="att-dept-list"><option value="SB_PROD"><option value="Admin"><option value="HR"><option value="Finance"><option value="IT"></datalist>
            <div class="form-group"><label>Position</label><input type="text" id="att-emp-position"></div>
            <div class="form-group"><label>Date Hired</label><input type="date" id="att-emp-hired"></div>
            <div class="form-group"><label>Status</label>
                <select id="att-emp-status">
                    <option value="Active">Active</option>
                    <option value="Resign">Resign</option>
                    <option value="Maternity Leave">Maternity Leave</option>
                    <option value="Paternity Leave">Paternity Leave</option>
                    <option value="Suspended">Suspended</option>
                    <option value="On Leave">On Leave</option>
                </select>
            </div>
        </div>
        <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal('attEmpModal')">Cancel</button><button class="btn btn-blue" onclick="attSaveEmployee()">Save</button></div>
    </div>
</div>

<!-- Edit Attendance Cell Modal -->
<div class="modal-overlay" id="attCellModal">
    <div class="modal-box">
        <div class="modal-header"><h3>Edit Attendance</h3><i class="fas fa-times" onclick="closeModal('attCellModal')"></i></div>
        <div class="modal-body">
            <div id="att-cell-info" style="background:#f0f9ff;padding:10px;border-radius:10px;margin-bottom:14px;"></div>

            <!-- Time In -->
            <div style="margin-bottom:10px;"><strong>Time In</strong></div>
            <div class="form-group">
                <input type="text" id="att-cell-timein" placeholder="e.g. 08:00 AM">
            </div>

            <!-- Time Out -->
            <div style="margin:10px 0 5px;"><strong>Time Out</strong></div>
            <div class="form-group">
                <input type="text" id="att-cell-timeout" placeholder="e.g. 05:00 PM">
            </div>

            <div class="form-group"><label>Status</label>
                <select id="att-cell-status" style="font-size:0.9rem;">
                    <option value="P">P — Present</option>
                    <option value="A">A — Absent</option>
                    <option value="L">L — Late</option>
                    <option value="U">U — Undertime</option>
                    <option value="RD">RD — Rest Day</option>
                    <option value="HD">HD — Half Day</option>
                    <option value="OL">OL — On Leave</option>
                    <option value="HL">HL — Half Day Leave</option>
                    <option value="H">H — Holiday</option>
                    <option value="SN">SN — Special Non-working</option>
                    <option value="">— Weekend / No entry —</option>
                </select>
            </div>
            <div class="form-group"><label>Remarks</label><input type="text" id="att-cell-remarks" placeholder="Optional note..."></div>
            <input type="hidden" id="att-cell-emp-id"><input type="hidden" id="att-cell-day">
        </div>
        <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal('attCellModal')">Cancel</button><button class="btn btn-blue" onclick="attSaveCell()">Save</button></div>
    </div>
</div>

<script>
    // Sidebar toggle
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', document.getElementById('sidebar').classList.contains('collapsed'));
    }
    (function() {
        if (localStorage.getItem('sidebarCollapsed') === 'true')
            document.getElementById('sidebar').classList.add('collapsed');
    })();

    // Time update
    function updateTime() {
        document.getElementById('current-time').innerText = new Date().toLocaleString('en-US', {
            timeZone:'Asia/Manila', hour12:true, month:'short', day:'numeric', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit'
        });
    }
    setInterval(updateTime, 1000); updateTime();

    function closeModal(id) { document.getElementById(id).style.display = 'none'; }
    function openModal(id) { document.getElementById(id).style.display = 'flex'; }

    // ========== ATTENDANCE MODULE ==========
    let allEmployees = [];
    let attendanceData = [];
    let attCurrentPage = 1;
    const ATT_PAGE_SIZE = 15;
    let currentDayRange = 1; // 1 = days 1-15, 2 = days 16-end
    let perfectBoardActive = false;

    // Helper functions
    function parseManualTime(str) {
        if (!str || !str.trim()) return '';
        const match = str.trim().match(/^(\d{1,2})(?::(\d{2}))?\s*(AM|PM|am|pm)?$/i);
        if (!match) return false;
        let h = parseInt(match[1], 10);
        let m = parseInt(match[2] || '0', 10);
        let ampm = (match[3] || '').toUpperCase();
        if (!ampm) {
            if (h === 24) h = 0;
        } else {
            if (ampm === 'PM' && h !== 12) h += 12;
            if (ampm === 'AM' && h === 12) h = 0;
        }
        return h.toString().padStart(2,'0') + ':' + m.toString().padStart(2,'0');
    }

    function formatTime12h(time24) {
        if (!time24) return '';
        const parts = time24.split(':');
        let hour = parseInt(parts[0], 10);
        const minute = parts[1];
        const ampm = hour >= 12 ? 'PM' : 'AM';
        hour = hour % 12 || 12;
        return `${hour}:${minute} ${ampm}`;
    }

    // Load data
    function loadEmployees() {
        fetch('api_employees.php?action=list')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    allEmployees = data.data;
                    rebuildDeptFilter();
                    rebuildPositionFilter();
                    loadAttendance();
                } else {
                    console.error('Failed to load employees', data.message);
                    alert('Error loading employees: ' + data.message);
                }
            })
            .catch(err => {
                console.error('Fetch error:', err);
                alert('Network error loading employees: ' + err.message);
            });
    }

    function loadAttendance() {
        const year = parseInt(document.getElementById('att-year').value);
        const month = parseInt(document.getElementById('att-month').value);
        fetch(`api_attendance.php?action=list&year=${year}&month=${month}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    attendanceData = data.data;
                    attRender();
                } else {
                    console.error('API error:', data.message);
                    alert('Error loading attendance: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                console.error('Fetch error:', err);
                alert('Network error: ' + err.message);
            });
    }

    let selectedDepts = [];
    let selectedPositions = [];

    function rebuildDeptFilter() {
        const activeEmployees = allEmployees.filter(e => !e.deleted_at);
        const depts = [...new Set(activeEmployees.map(e => e.department).filter(Boolean))].sort();
        const dropdown = document.getElementById('dept-dropdown');
        dropdown.innerHTML = depts.map(d => `
            <div class="att-multi-select-item ${selectedDepts.includes(d) ? 'selected' : ''}" onclick="toggleDeptFilter('${d}')">
                <input type="checkbox" ${selectedDepts.includes(d) ? 'checked' : ''}> ${d}
            </div>
        `).join('');
        updateDeptLabel();
    }

    function rebuildPositionFilter() {
        const activeEmployees = allEmployees.filter(e => !e.deleted_at);
        const positions = [...new Set(activeEmployees.map(e => e.position).filter(Boolean))].sort();
        const dropdown = document.getElementById('position-dropdown');
        dropdown.innerHTML = positions.map(p => `
            <div class="att-multi-select-item ${selectedPositions.includes(p) ? 'selected' : ''}" onclick="togglePositionFilter('${p}')">
                <input type="checkbox" ${selectedPositions.includes(p) ? 'checked' : ''}> ${p}
            </div>
        `).join('');
        updatePositionLabel();
    }

    function toggleMultiSelect(type) {
        const container = document.getElementById(type === 'dept' ? 'dept-multi-select' : 'position-multi-select');
        container.classList.toggle('open');
        event.stopPropagation();
    }

    function toggleDeptFilter(dept) {
        if (selectedDepts.includes(dept)) {
            selectedDepts = selectedDepts.filter(d => d !== dept);
        } else {
            selectedDepts.push(dept);
        }
        rebuildDeptFilter();
        applyFilters();
    }

    function togglePositionFilter(position) {
        if (selectedPositions.includes(position)) {
            selectedPositions = selectedPositions.filter(p => p !== position);
        } else {
            selectedPositions.push(position);
        }
        rebuildPositionFilter();
        applyFilters();
    }

    function updateDeptLabel() {
        const label = document.getElementById('dept-filter-label');
        if (selectedDepts.length === 0) {
            label.textContent = 'All Departments';
        } else if (selectedDepts.length === 1) {
            label.textContent = selectedDepts[0];
        } else {
            label.textContent = `${selectedDepts.length} Departments`;
        }
    }

    function updatePositionLabel() {
        const label = document.getElementById('position-filter-label');
        if (selectedPositions.length === 0) {
            label.textContent = 'All Positions';
        } else if (selectedPositions.length === 1) {
            label.textContent = selectedPositions[0];
        } else {
            label.textContent = `${selectedPositions.length} Positions`;
        }
    }

    document.addEventListener('click', function(e) {
        document.querySelectorAll('.att-multi-select').forEach(ms => {
            if (!ms.contains(e.target)) ms.classList.remove('open');
        });
    });

    function attMonthChange() {
        perfectBoardActive = false;
        document.getElementById('perfect-board-btn').style.display = 'inline-block';
        document.getElementById('back-to-normal-btn').style.display = 'none';
        document.getElementById('dayRangeButtons').style.display = 'flex';
        document.getElementById('att-summary-cards').style.display = 'grid';
        document.getElementById('att-legend').style.display = 'flex';
        document.getElementById('att-hdr-title').innerText = 'ATTENDANCE REPORT';
        attCurrentPage = 1;
        currentDayRange = 1;
        document.getElementById('range1').classList.add('active');
        document.getElementById('range2').classList.remove('active');
        loadAttendance();
    }

    function setDayRange(range) {
        if (perfectBoardActive) return;
        currentDayRange = range;
        document.getElementById('range1').classList.toggle('active', range === 1);
        document.getElementById('range2').classList.toggle('active', range === 2);
        attRender();
    }

    function applyFilters() {
        attCurrentPage = 1;
        attRender();
    }

    // Toggle Perfect Board
    function togglePerfectBoard() {
        perfectBoardActive = !perfectBoardActive;
        const btnPerfect = document.getElementById('perfect-board-btn');
        const btnBack = document.getElementById('back-to-normal-btn');
        if (perfectBoardActive) {
            btnPerfect.style.display = 'none';
            btnBack.style.display = 'inline-block';
            document.getElementById('dayRangeButtons').style.display = 'none';
            document.getElementById('att-summary-cards').style.display = 'none';
            document.getElementById('att-legend').style.display = 'none';
            document.getElementById('att-hdr-title').innerText = 'PERFECT ATTENDANCE';
        } else {
            btnPerfect.style.display = 'inline-block';
            btnBack.style.display = 'none';
            document.getElementById('dayRangeButtons').style.display = 'flex';
            document.getElementById('att-summary-cards').style.display = 'grid';
            document.getElementById('att-legend').style.display = 'flex';
            document.getElementById('att-hdr-title').innerText = 'ATTENDANCE REPORT';
        }
        attCurrentPage = 1;
        attRender();
    }

    // Check if employee has perfect attendance for the entire month
    function isPerfectForMonth(emp, year, month) {
        const daysInMonth = new Date(year, month, 0).getDate();
        for (let d = 1; d <= daysInMonth; d++) {
            const dow = new Date(year, month-1, d).getDay();
            if (dow === 0 || dow === 6) continue; // skip weekends
            const cell = emp.days[d] || {};
            const validStatuses = ['P', 'H', 'SN'];
            if (!validStatuses.includes(cell.status)) return false;
        }
        return true;
    }

    // Get filtered list (for exports)
    function getFilteredEmployees() {
        const year = parseInt(document.getElementById('att-year').value);
        const month = parseInt(document.getElementById('att-month').value);
        const search = document.getElementById('att-search')?.value.toLowerCase() || '';
        const deptF = selectedDepts;
        const positionF = selectedPositions;

        // Include all non-deleted employees (show all statuses)
        let visibleEmployees = allEmployees.filter(e => !e.deleted_at);

        let combined = visibleEmployees.map(emp => {
            const att = attendanceData.find(a => a.id == emp.id) || { days: {} };
            return {
                id: emp.id,
                ee_id: emp.employee_id,
                name: emp.full_name,
                position: emp.position,
                department: emp.department,
                status: emp.status,
                days: att.days || {}
            };
        });

        let filtered = combined.filter(e => {
            const matchSearch = !search || e.name.toLowerCase().includes(search) || e.ee_id.toLowerCase().includes(search);
            const matchDept = deptF.length === 0 || (e.department && deptF.includes(e.department));
            const matchPosition = positionF.length === 0 || (e.position && positionF.includes(e.position));
            return matchSearch && matchDept && matchPosition;
        });

        if (perfectBoardActive) {
            filtered = filtered.filter(emp => isPerfectForMonth(emp, year, month));
        }
        return filtered;
    }

    // Helper to compute stats for an employee (present days and workdays)
    function getEmployeeStats(emp, startDay, endDay, year, month) {
        let workdays = 0;
        let present = 0;
        let absent = 0;
        let late = 0;
        let undertime = 0;
        let onLeave = 0;
        let halfDay = 0;
        let remarksArr = [];

        for (let d = startDay; d <= endDay; d++) {
            const dow = new Date(year, month-1, d).getDay();
            const isWk = dow === 0 || dow === 6;
            const cell = emp.days[d] || {};
            const status = cell.status || (isWk ? '' : '');
            const rem = cell.remarks || '';

            if (status) {
                workdays++;
                if (status === 'P') present++;
                else if (status === 'A') absent++;
                else if (status === 'L') { present++; late++; }
                else if (status === 'U') { present++; undertime++; }
                else if (status === 'OL') { present++; onLeave++; }
                else if (status === 'HL') { present++; halfDay++; }
                else if (status === 'HD') { present++; halfDay++; }
                else if (status === 'RD') present++;
                else if (status === 'H' || status === 'SN') present++;
            } else if (!isWk) {
                workdays++;
            }
            if (rem) remarksArr.push(`${d}/${month}: ${rem}`);
        }
        const pct = workdays > 0 ? (present / workdays) * 100 : 0;
        return { workdays, present, absent, late, undertime, onLeave, halfDay, pct, remarksArr };
    }

    // Main render function
    function attRender() {
        const year = parseInt(document.getElementById('att-year').value);
        const month = parseInt(document.getElementById('att-month').value);
        const search = document.getElementById('att-search')?.value.toLowerCase() || '';
        const deptF = selectedDepts;
        const positionF = selectedPositions;

        const monthNames = ['','JANUARY','FEBRUARY','MARCH','APRIL','MAY','JUNE','JULY','AUGUST','SEPTEMBER','OCTOBER','NOVEMBER','DECEMBER'];
        document.getElementById('att-hdr-period').textContent = monthNames[month] + ' ' + year;

        const daysInMonth = new Date(year, month, 0).getDate();
        let startDay, endDay;
        if (perfectBoardActive) {
            startDay = 1;
            endDay = daysInMonth;
        } else {
            if (currentDayRange === 1) {
                startDay = 1; endDay = 15;
            } else {
                startDay = 16; endDay = daysInMonth;
            }
            if (endDay < startDay) endDay = startDay;
        }

        const dayNames = ['Su','Mo','Tu','We','Th','Fr','Sa'];

        // Include all non-deleted employees (show all statuses)
        let visibleEmployees = allEmployees.filter(e => !e.deleted_at);

        let combined = visibleEmployees.map(emp => {
            const att = attendanceData.find(a => a.id == emp.id) || { days: {} };
            return {
                id: emp.id,
                ee_id: emp.employee_id,
                name: emp.full_name,
                position: emp.position,
                department: emp.department,
                status: emp.status,
                days: att.days || {}
            };
        });

        let filtered = combined.filter(e => {
            const matchSearch = !search || e.name.toLowerCase().includes(search) || e.ee_id.toLowerCase().includes(search);
            const matchDept = deptF.length === 0 || (e.department && deptF.includes(e.department));
            const matchPosition = positionF.length === 0 || (e.position && positionF.includes(e.position));
            return matchSearch && matchDept && matchPosition;
        });

        if (perfectBoardActive) {
            filtered = filtered.filter(emp => isPerfectForMonth(emp, year, month));
        }

        const totalPages = Math.max(1, Math.ceil(filtered.length / ATT_PAGE_SIZE));
        if (attCurrentPage > totalPages) attCurrentPage = totalPages;
        const start = (attCurrentPage - 1) * ATT_PAGE_SIZE;
        const emps = filtered.slice(start, start + ATT_PAGE_SIZE);

        const thead = document.getElementById('att-thead');
        const tbody = document.getElementById('att-tbody');

        if (!emps.length) {
            let colspan = perfectBoardActive ? 6 : (12 + (endDay-startDay+1));
            tbody.innerHTML = `<tr><td colspan="${colspan}" class="att-empty"><i class="fas fa-users"></i><div>No employees found</div></td></tr>`;
            document.getElementById('att-s-total').textContent = visibleEmployees.length;
            document.getElementById('att-s-present').textContent = '0';
            document.getElementById('att-s-absent').textContent = '0';
            document.getElementById('att-s-late').textContent = '0';
            document.getElementById('att-s-undertime').textContent = '0';
            document.getElementById('att-pagination').innerHTML = '';
            if (perfectBoardActive) {
                thead.innerHTML = '<tr><th>Employee ID</th><th>Employee Name</th><th>Department</th><th>Position</th><th>Perfect</th></tr>';
            }
            return;
        }

        if (perfectBoardActive) {
            thead.innerHTML = `
                <tr>
                    <th>Employee ID</th>
                    <th>Employee Name</th>
                    <th>Department</th>
                    <th>Position</th>
                    <th>Perfect</th>
                </tr>
            `;

            tbody.innerHTML = emps.map(emp => {
                return `
                    <tr data-id="${emp.id}" data-status="${emp.status}" class="${emp.status !== 'Active' ? 'inactive-row' : ''}">
                        <td class="att-col-fixed">${emp.ee_id}</td>
                        <td class="att-col-fixed att-col-name">${emp.name}</td>
                        <td class="att-col-fixed att-col-dept">${emp.department || '—'}</td>
                        <td class="att-col-fixed att-col-position">${emp.position || '—'}</td>
                        <td><i class="fas fa-check-circle perfect-check" title="Perfect Attendance"></i></td>
                    </tr>
                `;
            }).join('');

            document.getElementById('att-s-total').textContent = visibleEmployees.length;
            document.getElementById('att-s-present').textContent = '—';
            document.getElementById('att-s-absent').textContent = '—';
            document.getElementById('att-s-late').textContent = '—';
            document.getElementById('att-s-undertime').textContent = '—';

        } else {
            // Normal board: detailed daily view
            let globalWorkdays = 0;
            for (let d = startDay; d <= endDay; d++) {
                const dow = new Date(year, month-1, d).getDay();
                if (dow !== 0 && dow !== 6) globalWorkdays++;
            }

            let totPresent=0, totAbsent=0, totLate=0, totUndertime=0, totOnLeave=0, totHalfDay=0;

            let thHtml = `
                <tr>
                    <th class="att-col-fixed">Employee ID</th>
                    <th class="att-col-fixed att-col-name">Employee Name</th>
                    <th class="att-col-fixed att-col-position">POSITION</th>
                    <th class="att-col-fixed att-col-dept">DEPARTMENT</th>`;
            for (let d = startDay; d <= endDay; d++) {
                const dow = new Date(year, month-1, d).getDay();
                const isWk = dow === 0 || dow === 6;
                const cls = isWk ? ' att-weekend' : '';
                thHtml += `<th class="${cls}" style="min-width:38px;" title="${dayNames[dow]} ${d}"><div class="att-day-head"><span class="att-day-num">${d}</span><span class="att-day-lbl">${dayNames[dow]}</span></div></th>`;
            }
            thHtml += `<th style="min-width:52px;">PRESENT</th>
                        <th style="min-width:50px;">ABSENT</th>
                        <th style="min-width:42px;">LATE</th>
                        <th style="min-width:60px;">UNDERTIME</th>
                        <th style="min-width:55px;">ON LEAVE</th>
                        <th style="min-width:55px;">HALF DAY</th>
                        <th style="min-width:55px;">TOTAL DAYS</th>
                        <th style="min-width:80px;">ATTENDANCE %</th>
                        <th style="min-width:140px;">REMARKS</th>
                        <th style="min-width:100px;">EMPLOYEE STATUS</th>
                        <th style="min-width:100px;">ACTIONS</th>
                    </tr>`;
            thead.innerHTML = thHtml;

            tbody.innerHTML = emps.map((emp, idx) => {
                const stats = getEmployeeStats(emp, startDay, endDay, year, month);
                const { workdays, present, absent, late, undertime, onLeave, halfDay, pct, remarksArr } = stats;
                const pctCls = pct >= 90 ? 'att-pct-hi' : pct >= 70 ? 'att-pct-md' : 'att-pct-lo';
                const pctDisplay = pct.toFixed(2) + '%';
                const isActive = emp.status === 'Active';
                const rowClass = isActive ? '' : 'inactive-row';

                totPresent += present;
                totAbsent  += absent;
                totLate    += late;
                totUndertime += undertime;
                totOnLeave += onLeave;
                totHalfDay += halfDay;

                let cells = '';
                for (let d = startDay; d <= endDay; d++) {
                    const dow = new Date(year, month-1, d).getDay();
                    const isWk = dow === 0 || dow === 6;
                    const cell = emp.days[d] || {};
                    const status = cell.status || (isWk ? '' : '');
                    const rem = cell.remarks || '';
                    const timeIn = cell.timeIn || '';
                    const timeOut = cell.timeOut || '';

                    let badge = '';
                    if (!status && isWk) {
                        badge = `<span class="att-cell-wk">—</span>`;
                    } else if (!status) {
                        badge = `<span style="color:#cbd5e1;">·</span>`;
                    } else {
                        const cls = {
                            'P':'att-cell-p', 'A':'att-cell-a', 'L':'att-cell-l',
                            'U':'att-cell-u', 'RD':'att-cell-rd', 'HD':'att-cell-hd',
                            'OL':'att-cell-ol', 'HL':'att-cell-hl', 'H':'att-cell-h', 'SN':'att-cell-sn'
                        }[status] || 'att-cell-wk';
                        if ((status === 'L' || status === 'U' || status === 'HD' || status === 'HL') && timeIn) {
                            let timeDisplay = status + ' ' + formatTime12h(timeIn);
                            if (timeOut) timeDisplay += ' - ' + formatTime12h(timeOut);
                            badge = `<span class="${cls}" title="${timeDisplay}">${timeDisplay}</span>`;
                        } else {
                            badge = `<span class="${cls}">${status}</span>`;
                        }
                    }

                    const title = rem ? ` title="${rem}"` : '';
                    cells += `<td${title} onclick="attOpenCell(${emp.id},${d},'${status}','${rem.replace(/'/g,"\\'")}','${timeIn}','${timeOut}',${year},${month})" style="cursor:pointer;">${badge}</td>`;
                }

                const remarkStr = remarksArr.slice(0,3).join('; ') + (remarksArr.length>3?'…':'');

                const actions = `
                    <div style="display:flex; gap:3px; justify-content:center;">
                        <button class="act-btn act-print" onclick="attPrintEmployee(${emp.id}, event)" title="Print this employee"><i class="fas fa-print"></i></button>
                        <button class="act-btn act-excel" onclick="attExportEmployeeExcel(${emp.id}, event)" title="Download Excel for this employee"><i class="fas fa-file-excel"></i></button>
                        <button class="act-btn act-ed" onclick="attEditEmployee(${emp.id}, event)" title="Edit"><i class="fas fa-pencil-alt"></i></button>
                        <button class="act-btn act-del" onclick="attDeleteEmployee(${emp.id},'${emp.name.replace(/'/g,"\\'")}', event)" title="Delete"><i class="fas fa-trash-alt"></i></button>
                    </div>
                `;

                return `
                    <tr data-id="${emp.id}" data-status="${emp.status}" class="${rowClass}">
                        <td class="att-col-fixed">${emp.ee_id}</td>
                        <td class="att-col-fixed att-col-name">${emp.name}</td>
                        <td class="att-col-fixed att-col-position">${emp.position || '—'}</td>
                        <td class="att-col-fixed att-col-dept">${emp.department || '—'}</td>
                        ${cells}
                        <td class="att-sum-col" style="color:#166534;">${present}</td>
                        <td class="att-sum-col" style="color:#dc2626;">${absent}</td>
                        <td class="att-sum-col" style="color:#f97316;">${late}</td>
                        <td class="att-sum-col" style="color:#7c3aed;">${undertime}</td>
                        <td class="att-sum-col" style="color:#0891b2;">${onLeave}</td>
                        <td class="att-sum-col" style="color:#854d0e;">${halfDay}</td>
                        <td class="att-sum-col">${workdays}</td>
                        <td><span class="att-pct-badge ${pctCls}">${pctDisplay}</span></td>
                        <td class="att-remarks-cell" title="${remarksArr.join('; ')}">${remarkStr || '—'}</td>
                        <td class="att-status-cell">${emp.status}</td>
                        <td>${actions}</td>
                    </tr>
                `;
            }).join('');

            document.getElementById('att-s-total').textContent = visibleEmployees.length;
            document.getElementById('att-s-present').textContent = filtered.length ? (totPresent / filtered.length).toFixed(1) : '0';
            document.getElementById('att-s-absent').textContent  = filtered.length ? (totAbsent / filtered.length).toFixed(1) : '0';
            document.getElementById('att-s-late').textContent    = totLate;
            document.getElementById('att-s-undertime').textContent = totUndertime;
        }

        // Pagination
        let pagHtml = '';
        if (totalPages > 1) {
            pagHtml += `<button class="att-page-btn" onclick="attGoToPage(${attCurrentPage-1})" ${attCurrentPage===1?'disabled':''}>« Prev</button>`;
            for (let i=1; i<=totalPages; i++) {
                if (i===attCurrentPage) pagHtml += `<span class="att-page-btn disabled">${i}</span>`;
                else pagHtml += `<button class="att-page-btn" onclick="attGoToPage(${i})">${i}</button>`;
            }
            pagHtml += `<button class="att-page-btn" onclick="attGoToPage(${attCurrentPage+1})" ${attCurrentPage===totalPages?'disabled':''}>Next »</button>`;
        }
        document.getElementById('att-pagination').innerHTML = pagHtml;
    }

    function attGoToPage(page) {
        attCurrentPage = page;
        attRender();
    }

    // Employee CRUD (unchanged)
    function attOpenAddEmployee() {
        document.getElementById('att-emp-edit-id').value = '';
        document.getElementById('att-emp-id').value = '';
        document.getElementById('att-emp-name').value = '';
        document.getElementById('att-emp-dept').value = '';
        document.getElementById('att-emp-position').value = '';
        document.getElementById('att-emp-hired').value = '';
        document.getElementById('att-emp-status').value = 'Active';
        document.getElementById('attEmpModalTitle').textContent = 'Add Employee';
        openModal('attEmpModal');
    }

    function attEditEmployee(empId, e) {
        if (e) e.stopPropagation();
        fetch(`api_employees.php?action=get&id=${empId}`)
            .then(res => res.json())
            .then(emp => {
                document.getElementById('att-emp-edit-id').value = emp.id;
                document.getElementById('att-emp-id').value = emp.employee_id;
                document.getElementById('att-emp-name').value = emp.full_name;
                document.getElementById('att-emp-dept').value = emp.department || '';
                document.getElementById('att-emp-position').value = emp.position || '';
                document.getElementById('att-emp-hired').value = emp.hired || '';
                document.getElementById('att-emp-status').value = emp.status || 'Active';
                document.getElementById('attEmpModalTitle').textContent = 'Edit Employee';
                openModal('attEmpModal');
            });
    }

    function attSaveEmployee() {
        const editId = document.getElementById('att-emp-edit-id').value;
        const payload = {
            id: editId ? parseInt(editId) : null,
            employee_id: document.getElementById('att-emp-id').value.trim(),
            full_name: document.getElementById('att-emp-name').value.trim(),
            department: document.getElementById('att-emp-dept').value.trim(),
            position: document.getElementById('att-emp-position').value.trim(),
            hired: document.getElementById('att-emp-hired').value,
            status: document.getElementById('att-emp-status').value
        };
        if (!payload.employee_id || !payload.full_name || !payload.department) {
            alert('Employee ID, Full Name, and Department are required.');
            return;
        }
        const action = editId ? 'update' : 'add';
        fetch(`api_employees.php?action=${action}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                closeModal('attEmpModal');
                loadEmployees();
            } else {
                alert(data.message || 'Error saving employee');
            }
        });
    }

    function attDeleteEmployee(empId, empName, e) {
        if (e) e.stopPropagation();
        if (!confirm(`Delete "${empName}"? This will mark them as deleted.`)) return;
        fetch('api_employees.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: empId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                loadEmployees();
            } else {
                alert(data.message || 'Error deleting employee');
            }
        });
    }

    // Cell edit
    function attOpenCell(empId, day, currentStatus, currentRemarks, timeIn, timeOut, year, month) {
        const emp = allEmployees.find(e => e.id == empId);
        if (!emp) return;
        const dayNames = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        const dow = new Date(year, month-1, day).getDay();
        const monthNames = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        document.getElementById('att-cell-info').innerHTML = `<i class="fas fa-user"></i> <strong>${emp.full_name}</strong> | ${dayNames[dow]}, ${monthNames[month]} ${day}, ${year}`;

        document.getElementById('att-cell-timein').value = timeIn ? formatTime12h(timeIn) : '';
        document.getElementById('att-cell-timeout').value = timeOut ? formatTime12h(timeOut) : '';
        document.getElementById('att-cell-status').value  = currentStatus || '';
        document.getElementById('att-cell-remarks').value = currentRemarks || '';
        document.getElementById('att-cell-emp-id').value  = empId;
        document.getElementById('att-cell-day').value     = day;
        window._attCellYear  = year;
        window._attCellMonth = month;
        openModal('attCellModal');
    }

    function attSaveCell() {
        const empId   = parseInt(document.getElementById('att-cell-emp-id').value);
        const day     = parseInt(document.getElementById('att-cell-day').value);
        const status  = document.getElementById('att-cell-status').value;
        const remarks = document.getElementById('att-cell-remarks').value.trim();
        const year    = window._attCellYear;
        const month   = window._attCellMonth;
        const dateStr = `${year}-${month.toString().padStart(2,'0')}-${day.toString().padStart(2,'0')}`;

        const rawIn = document.getElementById('att-cell-timein').value;
        const rawOut = document.getElementById('att-cell-timeout').value;
        const timeIn = parseManualTime(rawIn);
        const timeOut = parseManualTime(rawOut);

        if (timeIn === false) { alert("Invalid Time In format. Use HH:MM AM/PM"); return; }
        if (timeOut === false) { alert("Invalid Time Out format. Use HH:MM AM/PM"); return; }

        const payload = {
            employee_id: empId,
            date: dateStr,
            status: status,
            timeIn: timeIn,
            timeOut: timeOut,
            remarks: remarks
        };

        fetch('api_attendance.php?action=save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                closeModal('attCellModal');
                loadAttendance();
            } else {
                alert('Error saving attendance: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            alert('Network error: ' + err.message);
        });
    }

// Export helpers (use getFilteredEmployees which already filters out Resign)
    function getExportRange() {
        const year = parseInt(document.getElementById('att-year').value);
        const month = parseInt(document.getElementById('att-month').value);
        const daysInMonth = new Date(year, month, 0).getDate();
        const rangeOption = document.querySelector('input[name="exportRange"]:checked').value;
        let startDay, endDay;
        if (rangeOption === 'full' || perfectBoardActive) {
            startDay = 1;
            endDay = daysInMonth;
        } else if (rangeOption === 'first') {
            startDay = 1;
            endDay = 15;
        } else if (rangeOption === 'second') {
            startDay = 16;
            endDay = daysInMonth;
        } else {
            // default to current view
            startDay = currentDayRange === 1 ? 1 : 16;
            endDay = currentDayRange === 1 ? 15 : daysInMonth;
        }
if (endDay < startDay) endDay = startDay;
        if (endDay > daysInMonth) endDay = daysInMonth;
        return { startDay, endDay, year, month, daysInMonth };
    }

    function attPrintEmployee(empId, event) {
        // Same as before (unchanged)
        if (event) event.stopPropagation();
        const emp = allEmployees.find(e => e.id == empId);
        if (!emp) return;
        const att = attendanceData.find(a => a.id == empId) || { days: {} };
        const { startDay, endDay, year, month } = getExportRange();
        const monthNames = ['','JANUARY','FEBRUARY','MARCH','APRIL','MAY','JUNE','JULY','AUGUST','SEPTEMBER','OCTOBER','NOVEMBER','DECEMBER'];
        const dayNames = ['Su','Mo','Tu','We','Th','Fr','Sa'];

        let dayRows = '';
        let workdays = 0, present = 0, absent = 0, late = 0, undertime = 0, onLeave = 0, halfDay = 0, remarksArr = [];

        for (let d = startDay; d <= endDay; d++) {
            const dow = new Date(year, month-1, d).getDay();
            const isWk = dow === 0 || dow === 6;
            const cell = att.days[d] || {};
            const status = cell.status || (isWk ? '' : '');
            const rem = cell.remarks || '';
            const timeIn = cell.timeIn || '';
            const timeOut = cell.timeOut || '';

            if (status) {
                workdays++;
                if (status === 'P') present++;
                else if (status === 'A') absent++;
                else if (status === 'L') { present++; late++; }
                else if (status === 'U') { present++; undertime++; }
                else if (status === 'OL') { present++; onLeave++; }
                else if (status === 'HL') { present++; halfDay++; }
                else if (status === 'HD') { present++; halfDay++; }
                else if (status === 'RD') present++;
            } else if (!isWk) {
                workdays++;
            }
            if (rem) remarksArr.push(`${d}/${month}: ${rem}`);

            let display = status || (isWk ? 'WK' : '');
            if ((status === 'L' || status === 'U' || status === 'HD' || status === 'HL') && timeIn) {
                display += ' ' + formatTime12h(timeIn);
                if (timeOut) display += ' - ' + formatTime12h(timeOut);
            }
            dayRows += `<tr><td>${d} (${dayNames[dow]})</td><td>${display || '—'}</td><td>${rem || '—'}</td></tr>`;
        }

        const pct = workdays > 0 ? ((present / workdays) * 100).toFixed(2) + '%' : '0%';

        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
            <head><title>Attendance Report - ${emp.full_name}</title>
            <style>
                body { font-family: Arial, sans-serif; margin:20px; }
                h2 { color: #1E326D; }
                table { border-collapse: collapse; width:100%; }
                th, td { border:1px solid #ccc; padding:6px; text-align:left; }
                th { background: #f0f0f0; }
                .summary { margin:15px 0; }
                .summary span { display:inline-block; margin-right:20px; }
            </style>
            </head>
            <body>
                <h2>Attendance Report</h2>
                <p><strong>Employee:</strong> ${emp.full_name} (${emp.employee_id})</p>
                <p><strong>Department:</strong> ${emp.department || '—'} | <strong>Position:</strong> ${emp.position || '—'}</p>
                <p><strong>Status:</strong> ${emp.status}</p>
                <p><strong>Period:</strong> ${monthNames[month]} ${year} (Days ${startDay}-${endDay})</p>
                
                <div class="summary">
                    <span><strong>Present:</strong> ${present}</span>
                    <span><strong>Absent:</strong> ${absent}</span>
                    <span><strong>Late:</strong> ${late}</span>
                    <span><strong>Undertime:</strong> ${undertime}</span>
                    <span><strong>On Leave:</strong> ${onLeave}</span>
                    <span><strong>Half Day:</strong> ${halfDay}</span>
                    <span><strong>Total Workdays:</strong> ${workdays}</span>
                    <span><strong>Attendance %:</strong> ${pct}</span>
                </div>
                
                <table>
                    <thead><tr><th>Day</th><th>Status / Time</th><th>Remarks</th></tr></thead>
                    <tbody>${dayRows}</tbody>
                </table>
                
                ${remarksArr.length ? `<p><strong>Remarks:</strong> ${remarksArr.join('; ')}</p>` : ''}
                <p><em>Generated on ${new Date().toLocaleString()}</em></p>
            </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
    }

    function attExportEmployeeExcel(empId, event) {
        // Same as before – unchanged
        if (event) event.stopPropagation();
        const emp = allEmployees.find(e => e.id == empId);
        if (!emp) return;
        const att = attendanceData.find(a => a.id == empId) || { days: {} };
        const { startDay, endDay, year, month } = getExportRange();
        const monthNames = ['','JANUARY','FEBRUARY','MARCH','APRIL','MAY','JUNE','JULY','AUGUST','SEPTEMBER','OCTOBER','NOVEMBER','DECEMBER'];
        const dayNames = ['Su','Mo','Tu','We','Th','Fr','Sa'];

        let present=0, absent=0, late=0, undertime=0, onLeave=0, halfDay=0, workdays=0, remarksArr = [];

        const dayHeaders = [];
        const dayCells = [];
        for (let d = startDay; d <= endDay; d++) {
            const dow = new Date(year, month-1, d).getDay();
            const isWk = dow === 0 || dow === 6;
            const cell = att.days[d] || {};
            const st = cell.status || (isWk ? 'WK' : '');
            if (st) {
                workdays++;
                if (st === 'P') present++;
                else if (st === 'A') absent++;
                else if (st === 'L') { present++; late++; }
                else if (st === 'U') { present++; undertime++; }
                else if (st === 'OL') { present++; onLeave++; }
                else if (st === 'HL') { present++; halfDay++; }
                else if (st === 'HD') { present++; halfDay++; }
                else if (st === 'RD') present++;
            } else if (!isWk) {
                workdays++;
            }
            if (cell.remarks) remarksArr.push(`${d}: ${cell.remarks}`);
            let display = st;
            if ((st==='L'||st==='U'||st==='HD'||st==='HL') && cell.timeIn) {
                display += ' ' + formatTime12h(cell.timeIn);
                if (cell.timeOut) display += ' - ' + formatTime12h(cell.timeOut);
            }
            dayHeaders.push(`${d}(${dayNames[dow]})`);
            dayCells.push(display);
        }

        const pct = workdays > 0 ? ((present / workdays) * 100).toFixed(2) + '%' : '0%';

        const headers = ['Employee ID','Employee Name','Position','Department','Employee Status', ...dayHeaders, 'PRESENT','ABSENT','LATE','UNDERTIME','ON LEAVE','HALF DAY','TOTAL DAYS','ATT%','REMARKS'];
        const row = [emp.employee_id, emp.full_name, emp.position||'—', emp.department||'', emp.status, ...dayCells, present, absent, late, undertime, onLeave, halfDay, workdays, pct, remarksArr.join('; ')];

        const csv = [
            `ATTENDANCE REPORT ${monthNames[month]} ${year} (Days ${startDay}-${endDay}) - ${emp.full_name}`,
            headers.join(','),
            row.map(c => `"${String(c).replace(/"/g,'""')}"`).join(',')
        ].join('\n');

        const blob = new Blob([csv], {type:'text/csv'});
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `Attendance_${emp.full_name.replace(/[^a-z0-9]/gi,'_')}_${monthNames[month]}_${year}.csv`;
        a.click();
    }

function attExportExcel() {
        const filtered = getFilteredEmployees();
        const { startDay, endDay, year, month } = getExportRange();
        const monthNames = ['','JANUARY','FEBRUARY','MARCH','APRIL','MAY','JUNE','JULY','AUGUST','SEPTEMBER','OCTOBER','NOVEMBER','DECEMBER'];
        const dayNames = ['Su','Mo','Tu','We','Th','Fr','Sa'];

        let workdays = 0;
        for (let d = startDay; d <= endDay; d++) {
            const dow = new Date(year, month-1, d).getDay();
            if (dow !== 0 && dow !== 6) workdays++;
        }

        if (perfectBoardActive) {
            const headers = ['Employee ID','Employee Name','Department','Position','Perfect'];
            const rows = filtered.map(emp => [emp.ee_id, emp.name, emp.department||'—', emp.position||'—', '✔']);
            const csv = [
                `PERFECT ATTENDANCE - ${monthNames[month]} ${year}`,
                headers.join(','),
                ...rows.map(r => r.map(c => `"${String(c).replace(/"/g,'""')}"`).join(','))
            ].join('\n');
            const blob = new Blob([csv], {type:'text/csv'});
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = `PerfectAttendance_${monthNames[month]}_${year}.csv`;
            a.click();
            return;
        }

        const dayHeaders = Array.from({length:endDay-startDay+1}, (_,i)=>{
            const d = startDay + i;
            const dow = new Date(year, month-1, d).getDay();
            return `${d}(${dayNames[dow]})`;
        });

        let rowsHtml = '';
        filtered.forEach(emp => {
            const att = attendanceData.find(a => a.id == emp.id) || { days: {} };
            let present=0, absent=0, late=0, undertime=0, onLeave=0, halfDay=0, remarksArr=[];
            let dayCells = '';
            let workdaysEmp = 0;
            for (let d = startDay; d <= endDay; d++) {
                const dow = new Date(year, month-1, d).getDay();
                const isWk = dow === 0 || dow === 6;
                const cell = att.days[d] || {};
                const st = cell.status || (isWk ? '' : '');
                const rem = cell.remarks || '';
                const timeIn = cell.timeIn || '';
                const timeOut = cell.timeOut || '';

                if (st) {
                    workdaysEmp++;
                    if (st === 'P') present++;
                    else if (st === 'A') absent++;
                    else if (st === 'L') { present++; late++; }
                    else if (st === 'U') { present++; undertime++; }
                    else if (st === 'OL') { present++; onLeave++; }
                    else if (st === 'HL') { present++; halfDay++; }
                    else if (st === 'HD') { present++; halfDay++; }
                    else if (st === 'RD') present++;
                } else if (!isWk) {
                    workdaysEmp++;
                }

                if (rem) remarksArr.push(`${d}: ${rem}`);

                let display = st || (isWk ? '—' : '');
                if ((st === 'L' || st === 'U' || st === 'HD' || st === 'HL') && timeIn) {
                    display = st + ' ' + formatTime12h(timeIn);
                    if (timeOut) display += ' - ' + formatTime12h(timeOut);
                }
                dayCells += `<td style="text-align:center;">${display}</td>`;
            }
            const totalDays = workdaysEmp;
            const pct = totalDays > 0 ? ((present/totalDays)*100).toFixed(2) + '%' : '0%';
            const pctClass = parseFloat(pct) >= 90 ? 'pct-hi' : (parseFloat(pct) >= 70 ? 'pct-md' : 'pct-lo');
            rowsHtml += `
                <tr>
                    <td>${emp.ee_id}</td>
                    <td>${emp.name}</td>
                    <td>${emp.position || '—'}</td>
                    <td>${emp.department || '—'}</td>
                    ${dayCells}
                    <td style="text-align:center;">${present}</td>
                    <td style="text-align:center;">${absent}</td>
                    <td style="text-align:center;">${late}</td>
                    <td style="text-align:center;">${undertime}</td>
                    <td style="text-align:center;">${onLeave}</td>
                    <td style="text-align:center;">${halfDay}</td>
                    <td style="text-align:center;">${totalDays}</td>
                    <td style="text-align:center;"><span class="pct-badge ${pctClass}">${pct}</span></td>
                    <td style="text-align:center;">${emp.status}</td>
                    <td>${remarksArr.join('; ')}</td>
                </tr>
            `;
        });

        const html = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Attendance Report</title>
                <style>
                    body { font-family: Arial, sans-serif; margin:20px; }
                    h2 { color: #1E326D; text-align:center; }
                    table { border-collapse: collapse; width:100%; font-size: 10px; }
                    th, td { border: 1px solid #ddd; padding: 4px; text-align: left; vertical-align: middle; }
                    th { background: #f0f0f0; }
                    .pct-badge { padding: 2px 6px; border-radius: 12px; font-weight: bold; }
                    .pct-hi { background: #dcfce7; color: #166534; }
                    .pct-md { background: #fff7ed; color: #9a3412; }
                    .pct-lo { background: #fee2e2; color: #991b1b; }
                    .summary { margin:20px 0; text-align:center; }
                </style>
            </head>
            <body>
                <h2>ATTENDANCE REPORT</h2>
                <div class="summary">
                    <strong>${monthNames[month]} ${year}</strong> (Days ${startDay}-${endDay})<br>
                    Employees Shown: ${filtered.length} | Workdays: ${workdays}
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th><th>Name</th><th>Position</th><th>Dept</th>
                            ${dayHeaders.map(h => `<th>${h}</th>`).join('')}
                            <th>P</th><th>A</th><th>L</th><th>U</th><th>OL</th><th>HL</th><th>TD</th><th>%</th><th>Status</th><th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rowsHtml}
                    </tbody>
                </table>
                <p style="text-align:center; margin-top:20px;">Generated on ${new Date().toLocaleString()}</p>
            </body>
            </html>
        `;

        const printWindow = window.open('', '_blank');
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.focus();
printWindow.print();
    }

    function attExportPDF() {
        const filtered = getFilteredEmployees();
        const { startDay, endDay, year, month } = getExportRange();
        const monthNames = ['','JANUARY','FEBRUARY','MARCH','APRIL','MAY','JUNE','JULY','AUGUST','SEPTEMBER','OCTOBER','NOVEMBER','DECEMBER'];
        const dayNames = ['Su','Mo','Tu','We','Th','Fr','Sa'];

        let workdays = 0;
        for (let d = startDay; d <= endDay; d++) {
            const dow = new Date(year, month-1, d).getDay();
            if (dow !== 0 && dow !== 6) workdays++;
        }

        if (perfectBoardActive) {
            const headers = ['Employee ID','Employee Name','Department','Position','Perfect'];
            const rows = filtered.map(emp => [emp.ee_id, emp.name, emp.department||'—', emp.position||'—', '✔']);
            const csv = [
                `PERFECT ATTENDANCE - ${monthNames[month]} ${year}`,
                headers.join(','),
                ...rows.map(r => r.map(c => `"${String(c).replace(/"/g,'""')}"`).join(','))
            ].join('\n');
            const blob = new Blob([csv], {type:'text/csv'});
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = `PerfectAttendance_${monthNames[month]}_${year}.csv`;
            a.click();
            alert('PDF export for Perfect Attendance is not available. CSV downloaded instead.');
            return;
        }

        const dayHeaders = Array.from({length:endDay-startDay+1}, (_,i)=>{
            const d = startDay + i;
            const dow = new Date(year, month-1, d).getDay();
            return `${d}(${dayNames[dow]})`;
        });

        let rowsHtml = '';
        filtered.forEach(emp => {
            const att = attendanceData.find(a => a.id == emp.id) || { days: {} };
            let present=0, absent=0, late=0, undertime=0, onLeave=0, halfDay=0, remarksArr=[];
            let dayCells = '';
            let workdaysEmp = 0;
            for (let d = startDay; d <= endDay; d++) {
                const dow = new Date(year, month-1, d).getDay();
                const isWk = dow === 0 || dow === 6;
                const cell = att.days[d] || {};
                const st = cell.status || (isWk ? '' : '');
                const rem = cell.remarks || '';
                const timeIn = cell.timeIn || '';
                const timeOut = cell.timeOut || '';

                if (st) {
                    workdaysEmp++;
                    if (st === 'P') present++;
                    else if (st === 'A') absent++;
                    else if (st === 'L') { present++; late++; }
                    else if (st === 'U') { present++; undertime++; }
                    else if (st === 'OL') { present++; onLeave++; }
                    else if (st === 'HL') { present++; halfDay++; }
                    else if (st === 'HD') { present++; halfDay++; }
                    else if (st === 'RD') present++;
                } else if (!isWk) {
                    workdaysEmp++;
                }

                if (rem) remarksArr.push(`${d}: ${rem}`);

                let display = st || (isWk ? '—' : '');
                if ((st === 'L' || st === 'U' || st === 'HD' || st === 'HL') && timeIn) {
                    display = st + ' ' + formatTime12h(timeIn);
                    if (timeOut) display += ' - ' + formatTime12h(timeOut);
                }
                dayCells += `<td style="text-align:center;">${display}</td>`;
            }
            const totalDays = workdaysEmp;
            const pct = totalDays > 0 ? ((present/totalDays)*100).toFixed(2) + '%' : '0%';
            rowsHtml += `
                <tr>
                    <td>${emp.ee_id}</td>
                    <td>${emp.name}</td>
                    <td>${emp.position || '—'}</td>
                    <td>${emp.department || '—'}</td>
                    ${dayCells}
                    <td style="text-align:center;">${present}</td>
                    <td style="text-align:center;">${absent}</td>
                    <td style="text-align:center;">${late}</td>
                    <td style="text-align:center;">${undertime}</td>
                    <td style="text-align:center;">${onLeave}</td>
                    <td style="text-align:center;">${halfDay}</td>
                    <td style="text-align:center;">${totalDays}</td>
                    <td style="text-align:center;">${pct}</td>
                    <td style="text-align:center;">${emp.status}</td>
                </tr>
            `;
        });

        const html = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Attendance Report - PDF</title>
                <style>
                    @page { size: landscape; margin: 0.5cm; }
                    body { font-family: Arial, sans-serif; margin: 5px; font-size: 9px; }
                    h2 { color: #1E326D; text-align:center; font-size: 14px; margin: 5px 0; }
                    .summary { margin: 10px 0; text-align:center; font-size: 10px; }
                    table { border-collapse: collapse; width: 100%; font-size: 8px; }
                    th, td { border: 1px solid #555; padding: 2px; text-align: center; }
                    th { background: #1E326D; color: white; }
                    .pct-badge { padding: 1px 4px; border-radius: 8px; font-size: 7px; }
                </style>
            </head>
            <body>
                <h2>ATTENDANCE REPORT</h2>
                <div class="summary">
                    <strong>${monthNames[month]} ${year}</strong> (Days ${startDay}-${endDay})<br>
                    Employees: ${filtered.length} | Workdays: ${workdays}
                </div>
                <table>
                    <thead>
                        <tr>
                            <th style="width:40px;">ID</th><th style="width:80px;">Name</th><th style="width:60px;">Position</th><th style="width:50px;">Dept</th>
                            ${dayHeaders.map(h => `<th style="width:25px;">${h}</th>`).join('')}
                            <th style="width:25px;">P</th><th style="width:25px;">A</th><th style="width:25px;">L</th><th style="width:25px;">U</th><th style="width:25px;">OL</th><th style="width:25px;">HL</th><th style="width:25px;">TD</th><th style="width:30px;">%</th><th style="width:40px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rowsHtml}
                    </tbody>
                </table>
                <p style="text-align:center; margin-top:10px; font-size: 8px;">Generated on ${new Date().toLocaleString()}</p>
            </body>
            </html>
        `;

        const printWindow = window.open('', '_blank');
        printWindow.document.write(html);
        printWindow.document.close();
        setTimeout(() => {
            printWindow.focus();
            printWindow.print();
        }, 500);
    }

    (function init() {
        const now = new Date();
        document.getElementById('att-month').value = now.getMonth() + 1;
        document.getElementById('att-year').value = now.getFullYear();
        loadEmployees();
    })();
</script>
</body>
</html>