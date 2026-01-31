<?php
namespace Aaditya\Cms\Models;

use Exception;

class Comment implements ModelInterface
{
    protected $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    public function create(array $data)
    {
        try {
            $createQuery = "INSERT INTO comment (blog_id, user_id, content) VALUES (?, ?, ?)";
            $prepStmt = $this->conn->prepare($createQuery);
            $prepStmt->bind_param("iis", $data['blog_id'], $data['user_id'], $data['content']);
            $prepStmt->execute();
            if ($prepStmt->affected_rows === 0) {
                throw new Exception("No comment created.");
            }
            return $prepStmt->insert_id;
        } catch (Exception $e) {
            throw new Exception("Error creating comment: " . $e->getMessage());
        }
    }

    public function read($id)
    {
        try {
            $selectQuery = "SELECT * FROM comment WHERE id = ?";
            $prepStmt = $this->conn->prepare($selectQuery);
            $prepStmt->bind_param("i", $id);
            $prepStmt->execute();
            $result = $prepStmt->get_result();
            return $result->fetch_assoc();
        } catch (Exception $e) {
            throw new Exception("Error reading comment: " . $e->getMessage());
        }
    }

    public function update($id, array $data)
    {
        try {
            $updateQuery = "UPDATE comment SET content = ? WHERE id = ?";
            $prepStmt = $this->conn->prepare($updateQuery);
            $prepStmt->bind_param("si", $data['content'], $id);
            $prepStmt->execute();
            if ($prepStmt->affected_rows === 0) {
                throw new Exception("No rows updated.");
            }
            // Return updated comment data as associative array
            return $this->read($id);
        } catch (Exception $e) {
            throw new Exception("Error updating comment: " . $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            $deleteQuery = "DELETE FROM comment WHERE id = ?";
            $prepStmt = $this->conn->prepare($deleteQuery);
            $prepStmt->bind_param("i", $id);
            $prepStmt->execute();
            if ($prepStmt->affected_rows === 0) {
                throw new Exception("No rows deleted.");
            }
            return true;
        } catch (Exception $e) {
            throw new Exception("Error deleting comment: " . $e->getMessage());
        }
    }

    public function getCommentsByBlogId($blogId)
    {
        try {
            $selectQuery = "SELECT comment.*, user.username FROM comment LEFT JOIN user ON comment.user_id = user.id WHERE comment.blog_id = ? ORDER BY comment.created_at DESC";
            $prepStmt = $this->conn->prepare($selectQuery);
            $prepStmt->bind_param("i", $blogId);
            $prepStmt->execute();
            $result = $prepStmt->get_result();

            $comments = [];
            while ($row = $result->fetch_assoc()) {
                $comments[] = $row;
            }
            return $comments;
        } catch (Exception $e) {
            throw new Exception("Error getting comments: " . $e->getMessage());
        }
    }
}