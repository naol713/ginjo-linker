<?php
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
$db = getDB(); $method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['slug'])) {
            $slug = sanitize($db, $_GET['slug']);
            $stmt = $db->prepare("SELECT b.*,a.F_name,a.L_name FROM Blog b LEFT JOIN Admin a ON b.Admin_ID=a.Admin_ID WHERE b.Slug=? AND b.Status='published'");
            $stmt->bind_param('s',$slug); $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if($row){ $db->query("UPDATE Blog SET Views=Views+1 WHERE Blog_ID={$row['Blog_ID']}"); respond(true,'Post found.',$row); }
            else respond(false,'Not found.',null,404);
        } elseif (isset($_GET['all'])) {
            $sql = "SELECT Blog_ID,Title,Slug,Excerpt,Category,Status,Cover_Emoji,Views,Created_At FROM Blog ORDER BY Created_At DESC";
            $rows = $db->query($sql)->fetch_all(MYSQLI_ASSOC);
            respond(true,'All posts.',$rows);
        } else {
            $cat = isset($_GET['category']) ? sanitize($db,$_GET['category']) : '';
            $sql = "SELECT Blog_ID,Title,Slug,Excerpt,Category,Cover_Emoji,Views,Created_At FROM Blog WHERE Status='published'";
            if($cat) $sql .= " AND Category='$cat'";
            $sql .= " ORDER BY Created_At DESC";
            respond(true,'Posts fetched.',$db->query($sql)->fetch_all(MYSQLI_ASSOC));
        }
        break;
    case 'POST':
        $body = getBody();
        $title   = sanitize($db,$body['title']   ?? '');
        $content = sanitize($db,$body['content'] ?? '');
        $excerpt = sanitize($db,$body['excerpt'] ?? '');
        $cat     = sanitize($db,$body['category']?? 'story');
        $status  = sanitize($db,$body['status']  ?? 'draft');
        $emoji   = sanitize($db,$body['emoji']   ?? '📰');
        $admin   = intval($body['admin_id'] ?? 1);
        if(!$title||!$content){ respond(false,'Title and content required.',null,400); }
        $slug = strtolower(preg_replace('/[^a-z0-9]+/','-',strtolower($title))).'-'.time();
        $stmt = $db->prepare("INSERT INTO Blog (Title,Slug,Content,Excerpt,Category,Status,Cover_Emoji,Admin_ID) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param('sssssssi',$title,$slug,$content,$excerpt,$cat,$status,$emoji,$admin);
        $stmt->execute() ? respond(true,'Post created.',['id'=>$db->insert_id,'slug'=>$slug],201) : respond(false,'Failed: '.$db->error,null,500);
        $stmt->close(); break;
    case 'PUT':
        $body = getBody(); $id = intval($body['id']??0);
        if(!$id){ respond(false,'ID required.',null,400); }
        $title   = sanitize($db,$body['title']   ?? '');
        $content = sanitize($db,$body['content'] ?? '');
        $excerpt = sanitize($db,$body['excerpt'] ?? '');
        $cat     = sanitize($db,$body['category']?? 'story');
        $status  = sanitize($db,$body['status']  ?? 'draft');
        $emoji   = sanitize($db,$body['emoji']   ?? '📰');
        $stmt = $db->prepare("UPDATE Blog SET Title=?,Content=?,Excerpt=?,Category=?,Status=?,Cover_Emoji=? WHERE Blog_ID=?");
        $stmt->bind_param('ssssssi',$title,$content,$excerpt,$cat,$status,$emoji,$id);
        $stmt->execute() ? respond(true,'Post updated.') : respond(false,'Failed.',null,500);
        $stmt->close(); break;
    case 'DELETE':
        $id = intval($_GET['id']??0);
        if(!$id){ respond(false,'ID required.',null,400); }
        $stmt = $db->prepare("DELETE FROM Blog WHERE Blog_ID=?");
        $stmt->bind_param('i',$id);
        $stmt->execute() ? respond(true,'Post deleted.') : respond(false,'Failed.',null,500);
        $stmt->close(); break;
    default: respond(false,'Method not allowed.',null,405);
}
?>
