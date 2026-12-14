<?php
function engagementActualHours(mysqli $conn, int $engagementId): float {
    $s=$conn->prepare("SELECT COALESCE(SUM(hours),0) FROM timesheets WHERE engagement_id=? AND status='Approved'");
    $s->bind_param('i',$engagementId); $s->execute(); return (float)$s->get_result()->fetch_row()[0];
}
