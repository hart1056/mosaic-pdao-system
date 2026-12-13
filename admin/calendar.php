<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);

// Payagan ang Admin (1) at Assistant (2)
if ($currentUser['role_id'] != 1 && $currentUser['role_id'] != 2) { header("Location: ../index.php"); exit(); }

// Fetch Events
$event_sql = "SELECT * FROM Calendar_Events ORDER BY event_date ASC";
$event_stmt = $pdo->prepare($event_sql);
$event_stmt->execute();
$events = $event_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Calendar - MOSAIC</title>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js'></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        
        /* BLUE THEME */
        :root { --pdao-color: #003366; --pdao-hover: #002244; }
        
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333;}
        
        .top-nav { display: flex; justify-content: space-between; align-items: center; padding: 15px 40px; background: white; border-bottom: 1px solid #ddd; }
        .logo-area { display: flex; align-items: center; gap: 10px; }
        .logo-icon { height: 50px; width: auto; }
        .logo-title { font-family: 'Oswald', sans-serif; font-size: 36px; font-weight: 700; color: #111; letter-spacing: 1px; line-height: 1; }
        .logo-subtitle { font-family: 'Oswald', sans-serif; font-size: 11px; color: #333; line-height: 1.2; border-left: 2px solid var(--pdao-color); padding-left: 10px;}
        
        .nav-links { display: flex; align-items: center; gap: 20px; }
        .nav-links a { text-decoration: none; color: #333; font-weight: bold; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;}
        .nav-links a:hover { color: var(--pdao-color); }
        
        .nav-icon { color: black; font-size: 24px; text-decoration: none; padding: 5px; transition: 0.2s; }
        .nav-icon:hover { color: #555; }

        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: var(--pdao-color); text-decoration: none; font-weight: bold; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }

        /* MAIN LAYOUT (Gaya sa President Page) */
        .calendar-layout { display: flex; gap: 30px; }
        
        .calendar-left { flex: 2; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .calendar-left h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: var(--pdao-color); margin-top: 0; margin-bottom: 20px; text-transform: uppercase;}
        
        .calendar-right { flex: 1; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); height: fit-content;}
        .calendar-right h3 { font-family: 'Oswald', sans-serif; font-size: 22px; color: var(--pdao-color); margin-top: 0; margin-bottom: 15px; border-bottom: 2px solid #eee; padding-bottom: 10px; text-transform: uppercase;}

        .event-list { list-style: none; padding: 0; margin: 0; }
        .event-list li { border-bottom: 1px solid #eee; padding: 15px 0; }
        .event-list li:last-child { border-bottom: none; }
        .event-date { font-family: 'Oswald', sans-serif; color: var(--pdao-color); font-size: 16px; margin-bottom: 5px; }
        .event-title { font-weight: bold; font-size: 15px; color: #333; margin-bottom: 5px; }
        .event-desc { font-size: 13px; color: #666; line-height: 1.4; }

        /* FORM PARA SA EVENT */
        .add-event-section { margin-top: 40px; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .add-event-section h3 { font-family: 'Oswald', sans-serif; font-size: 24px; color: var(--pdao-color); margin-top: 0; margin-bottom: 20px; border-left: 4px solid var(--pdao-color); padding-left: 15px;}
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; font-size: 14px; margin-bottom: 8px; color: #333;}
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 4px; font-family: inherit; box-sizing: border-box; font-size: 14px;}
        .btn-submit { background-color: var(--pdao-color); color: white; padding: 12px 25px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; text-transform: uppercase; letter-spacing: 1px; transition: 0.2s;}
        .btn-submit:hover { background-color: var(--pdao-hover); }

        /* TABLE PARA SA MANAGE EVENTS */
        .manage-events-table { width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 8px; overflow: hidden;}
        .manage-events-table th, .manage-events-table td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px;}
        .manage-events-table th { background: #f8f9fa; color: var(--pdao-color); text-transform: uppercase; font-size: 12px;}
        .btn-delete { background-color: #c62828; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; font-size: 12px; font-weight: bold;}
    </style>
</head>
<body>
    <!-- TOP NAVIGATION -->
    <div class="top-nav">
        <div class="logo-area">
            <img src="../logo.jpg" class="logo-icon" alt="MOSAIC Logo" onerror="this.style.display='none'">
            <div class="logo-title">MOSAIC</div>
            <div class="logo-subtitle">Federation of Maasin City Persons<br>with Disability, Inc.</div>
        </div>
        <div class="nav-links">
            <a href="officer_dashboard.php">HOME</a>
            <div class="separator"></div>
            <a href="../discussion.php" class="nav-icon" title="Discussion Board"><i class="fa-regular fa-comments"></i></a>
        </div>
    </div>

    <div class="container">
        <a href="officer_dashboard.php" class="back-link">&larr; Back to Dashboard</a>

        <!-- CALENDAR & EVENTS LAYOUT (Gaya sa President) -->
        <div class="calendar-layout">
            <div class="calendar-left">
                <h2>Calendar</h2>
                <div id='calendar'></div>
            </div>
            
            <div class="calendar-right">
                <h3>Events & Agenda</h3>
                <ul class="event-list">
                    <?php if (count($events) > 0) {
                        foreach ($events as $event) { ?>
                            <li>
                                <div class="event-date"><?php echo date('F j, Y', strtotime($event['event_date'])); ?></div>
                                <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
                                <div class="event-desc"><?php echo nl2br(htmlspecialchars($event['description'])); ?></div>
                            </li>
                        <?php } } else { ?>
                            <li>No upcoming events.</li>
                    <?php } ?>
                </ul>
            </div>
        </div>

        <!-- FORM PARA MAKAGAWA NG BAGONG EVENT -->
        <div class="add-event-section">
            <h3>Add New Event</h3>
            <form action="../core/handleForms.php" method="POST">
                <div class="form-group">
                    <label>Event Title</label>
                    <input type="text" name="event_title" required>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="event_date" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="event_desc" rows="3" required></textarea>
                </div>
                <button type="submit" name="addEventBtn" class="btn-submit">Add Event</button>
            </form>
        </div>
        
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                height: 'auto',
                headerToolbar: { left: 'prev', center: 'title', right: 'next' },
                events: '../get-events.php',
                eventColor: '#003366', /* Blue theme */
                eventTextColor: 'white',
                dayMaxEvents: 2
            });
            calendar.render();
        });
    </script>
</body>
</html>
