<?php

namespace Aaditya\Cms\Models;

use Aaditya\Cms\Exceptions\ModelException;

class Blog implements ModelInterface
{
    /** @var \mysqli */
    protected $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    public function create(array $data)
    {
        try {
            // Generate slug from title
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['title'])));
            $slug = trim($slug, '-');
            $check = $this->conn->prepare("SELECT id FROM blog WHERE slug = ?");
            $check->bind_param("s", $slug);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                 $slug .= '-' . time();
            }

            $createQuery = "INSERT INTO blog (title, slug, content, user_id, thumbnail_url, category, excerpt) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $prepStmt = $this->conn->prepare($createQuery);
            $prepStmt->bind_param("sssisss", $data['title'], $slug, $data['content'], $data['user_id'], $data['thumbnail_url'], $data['category'], $data['excerpt']);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            return $prepStmt->insert_id;
        } catch (\Exception $e) {
            throw new ModelException("Error creating blog: " . $e->getMessage());
        }
    }

    public function read($id)
    {
        try {
            // Check if ID is numeric or slug
            $field = is_numeric($id) ? 'id' : 'slug';
            
            $selectQuery = "SELECT blog.*, user.username, user.email, user.created_at as user_joined, user.bio as author_bio,
                            (SELECT COUNT(*) FROM comment WHERE comment.blog_id = blog.id) as comments_count,
                            (SELECT COUNT(*) FROM likes WHERE likes.blog_id = blog.id) as likes_count
                            FROM blog 
                            LEFT JOIN user ON blog.user_id = user.id 
                            WHERE blog.$field = ?";
                            
            $prepStmt = $this->conn->prepare($selectQuery);
            $type = is_numeric($id) ? "i" : "s";
            $prepStmt->bind_param($type, $id);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            $result = $prepStmt->get_result();
            if ($result->num_rows === 0) {
                 return null;
            }
            
            $blog = $result->fetch_assoc();
            
            // Fetch validation of ownership/context not needed here
            return $blog;
        } catch (\Exception $e) {
            throw new ModelException("Error reading blog: " . $e->getMessage());
        }
    }

    public function update($id, array $data)
    {
        try {
            $thumbnail_url = isset($data['thumbnail_url']) ? $data['thumbnail_url'] : '';
            $category = isset($data['category']) ? $data['category'] : 'General';
            $excerpt = isset($data['excerpt']) ? $data['excerpt'] : '';

            $updateQuery = "UPDATE blog SET title = ?, content = ?, thumbnail_url = ?, category = ?, excerpt = ? WHERE id = ?";
            $prepStmt = $this->conn->prepare($updateQuery);
            $prepStmt->bind_param("sssssi", $data['title'], $data['content'], $thumbnail_url, $category, $excerpt, $id);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            // Return updated blog data as associative array
            return $this->read($id);
        } catch (\Exception $e) {
            throw new ModelException("Error updating blog: " . $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            $deleteQuery = "DELETE FROM blog WHERE id = ?";
            $prepStmt = $this->conn->prepare($deleteQuery);
            $prepStmt->bind_param("i", $id);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            if ($prepStmt->affected_rows === 0) {
                throw new ModelException("No rows deleted.");
            }
            
            return true;
        } catch (\Exception $e) {
            throw new ModelException("Error deleting blog: " . $e->getMessage());
        }
    }

    public function getAllBlogs($currentUserId = null)
    {
        try {
            $selectQuery = "SELECT blog.*, user.username, 
                            (SELECT COUNT(*) FROM comment WHERE comment.blog_id = blog.id) as comments_count,
                            (SELECT COUNT(*) FROM likes WHERE likes.blog_id = blog.id) as likes_count";
            
            if ($currentUserId) {
                $selectQuery .= ", (SELECT COUNT(*) FROM saved_blogs WHERE saved_blogs.blog_id = blog.id AND saved_blogs.user_id = ?) as is_saved";
                $selectQuery .= ", (SELECT COUNT(*) FROM likes WHERE likes.blog_id = blog.id AND likes.user_id = ?) as is_liked";
            }

            $selectQuery .= " FROM blog 
                            LEFT JOIN user ON blog.user_id = user.id 
                            ORDER BY blog.created_at DESC";
            
            $stmt = $this->conn->prepare($selectQuery);
            
            if ($currentUserId) {
                // Determine parameter types. Both are integers.
                $stmt->bind_param("ii", $currentUserId, $currentUserId);
            }
            
            if (!$stmt->execute()) {
                 throw new ModelException("Error executing query: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            
            if (!$result) {
                throw new ModelException("Error in getting result: " . $this->conn->error);
            }
            
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error reading blogs: " . $e->getMessage());
        }
    }

    public function getFollowingBlogs($currentUserId)
    {
        try {
            $selectQuery = "SELECT blog.*, user.username, 
                            (SELECT COUNT(*) FROM comment WHERE comment.blog_id = blog.id) as comments_count,
                            (SELECT COUNT(*) FROM likes WHERE likes.blog_id = blog.id) as likes_count,
                            (SELECT COUNT(*) FROM saved_blogs WHERE saved_blogs.blog_id = blog.id AND saved_blogs.user_id = ?) as is_saved,
                            (SELECT COUNT(*) FROM likes WHERE likes.blog_id = blog.id AND likes.user_id = ?) as is_liked
                            FROM blog 
                            JOIN follows ON blog.user_id = follows.followed_id
                            LEFT JOIN user ON blog.user_id = user.id 
                            WHERE follows.follower_id = ?
                            ORDER BY blog.created_at DESC";
            
            $stmt = $this->conn->prepare($selectQuery);
            $stmt->bind_param("iii", $currentUserId, $currentUserId, $currentUserId);
            
            if (!$stmt->execute()) {
                 throw new ModelException("Error executing query: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error reading following blogs: " . $e->getMessage());
        }
    }

    public function searchBlogs($filters)
    {
        try {
            // Backward compatibility if just a string string is passed
            if (is_string($filters)) {
                $filters = ['q' => $filters];
            }

            $query = "SELECT blog.*, user.username as author_name 
                      FROM blog 
                      LEFT JOIN user ON blog.user_id = user.id 
                      WHERE 1=1";
            
            $params = [];
            $types = "";

            if (!empty($filters['q'])) {
                $query .= " AND (blog.title LIKE ? OR user.username LIKE ? OR blog.category LIKE ?)";
                $searchTerm = "%" . $filters['q'] . "%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $types .= "sss";
            }

            if (!empty($filters['category'])) {
                $query .= " AND blog.category = ?";
                $params[] = $filters['category'];
                $types .= "s";
            }

            if (!empty($filters['author'])) {
                $query .= " AND user.username = ?";
                $params[] = $filters['author'];
                $types .= "s";
            }

            if (!empty($filters['date_from'])) {
                $query .= " AND blog.created_at >= ?";
                $params[] = $filters['date_from'];
                $types .= "s";
            }

            if (!empty($filters['date_to'])) {
                $query .= " AND blog.created_at <= ?";
                $params[] = $filters['date_to'];
                $types .= "s";
            }

            $query .= " ORDER BY blog.created_at DESC LIMIT 50";

            $stmt = $this->conn->prepare($query);
            
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }

            if (!$stmt->execute()) {
                throw new ModelException("Execution failed: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error searching blogs: " . $e->getMessage());
        }
    }

    public function getBlogsByUserId($userId)
    {
        try {
            $selectQuery = "SELECT blog.*, 
                            (SELECT COUNT(*) FROM comment WHERE comment.blog_id = blog.id) as comments_count,
                            (SELECT COUNT(*) FROM likes WHERE likes.blog_id = blog.id) as likes_count
                            FROM blog 
                            WHERE user_id = ? 
                            ORDER BY created_at DESC";
            $prepStmt = $this->conn->prepare($selectQuery);
            $prepStmt->bind_param("i", $userId);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            $result = $prepStmt->get_result();
            if (!$result) {
                throw new ModelException("Error in getting result: " . $prepStmt->error);
            }
            
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error reading user blogs: " . $e->getMessage());
        }
    }

    public function getOtherBlogsByAuthor($userId, $excludeBlogId, $limit = 3)
    {
        try {
            $selectQuery = "SELECT id, title, slug, created_at, thumbnail_url 
                            FROM blog 
                            WHERE user_id = ? AND id != ?
                            ORDER BY created_at DESC 
                            LIMIT ?";
                            
            $stmt = $this->conn->prepare($selectQuery);
            $stmt->bind_param("iii", $userId, $excludeBlogId, $limit);
            
            if (!$stmt->execute()) {
                 throw new ModelException("Execution failed: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error fetching other blogs: " . $e->getMessage());
        }
    }

    public function getSavedBlogs($userId)
    {
        try {
            $selectQuery = "SELECT blog.*, 
                            user.username,
                            saved_blogs.created_at as saved_at,
                            (SELECT COUNT(*) FROM comment WHERE comment.blog_id = blog.id) as comments_count,
                            (SELECT COUNT(*) FROM likes WHERE likes.blog_id = blog.id) as likes_count
                            FROM saved_blogs
                            JOIN blog ON saved_blogs.blog_id = blog.id
                            LEFT JOIN user ON blog.user_id = user.id
                            WHERE saved_blogs.user_id = ? 
                            ORDER BY saved_blogs.created_at DESC";
            $prepStmt = $this->conn->prepare($selectQuery);
            $prepStmt->bind_param("i", $userId);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            $result = $prepStmt->get_result();
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error reading saved blogs: " . $e->getMessage());
        }
    }

    public function getBlogsByCategory($category)
    {
        try {
            $selectQuery = "SELECT blog.*, user.username,
                            (SELECT COUNT(*) FROM comment WHERE comment.blog_id = blog.id) as comments_count,
                            (SELECT COUNT(*) FROM likes WHERE likes.blog_id = blog.id) as likes_count
                            FROM blog 
                            LEFT JOIN user ON blog.user_id = user.id 
                            WHERE blog.category = ?
                            ORDER BY blog.created_at DESC";
            $prepStmt = $this->conn->prepare($selectQuery);
            $prepStmt->bind_param("s", $category);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            $result = $prepStmt->get_result();
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error reading blogs by category: " . $e->getMessage());
        }
    }
    public function getAllCategories()
    {
        try {
            $query = "SELECT DISTINCT category FROM blog WHERE category IS NOT NULL AND category != '' ORDER BY category ASC";
            $result = $this->conn->query($query);
            
            if (!$result) {
                throw new ModelException("Error fetching categories: " . $this->conn->error);
            }
            
            $categories = [];
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row['category'];
            }
            
            return $categories;
        } catch (\Exception $e) {
            throw new ModelException("Error fetching categories: " . $e->getMessage());
        }
    }
    public function toggleSave($userId, $blogId) {
        try {
            if ($this->isSaved($userId, $blogId)) {
                $stmt = $this->conn->prepare("DELETE FROM saved_blogs WHERE user_id = ? AND blog_id = ?");
                $stmt->bind_param("ii", $userId, $blogId);
                $stmt->execute();
                return false;
            } else {
                // Create
                $stmt = $this->conn->prepare("INSERT INTO saved_blogs (user_id, blog_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $userId, $blogId);
                $stmt->execute();
                return true;
            }
        } catch (\Exception $e) {
            throw new ModelException("Error toggling save: " . $e->getMessage());
        }
    }

    public function isSaved($userId, $blogId) {
        try {
            $check = $this->conn->prepare("SELECT id FROM saved_blogs WHERE user_id = ? AND blog_id = ?");
            $check->bind_param("ii", $userId, $blogId);
            $check->execute();
            return $check->get_result()->num_rows > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function toggleLike($userId, $blogId) {
        try {
            $isLiked = false;
            
            // Checks if already liked, if not add into the entry
            if ($this->isLiked($userId, $blogId)) {
                $stmt = $this->conn->prepare("DELETE FROM likes WHERE user_id = ? AND blog_id = ?");
                $stmt->bind_param("ii", $userId, $blogId);
                $stmt->execute();
                $isLiked = false;
            } else {
                $stmt = $this->conn->prepare("INSERT INTO likes (user_id, blog_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $userId, $blogId);
                $stmt->execute();
                $isLiked = true;
            }

            // Get updated like count
            $countStmt = $this->conn->prepare("SELECT COUNT(*) as count FROM likes WHERE blog_id = ?");
            $countStmt->bind_param("i", $blogId);
            $countStmt->execute();
            $countResult = $countStmt->get_result()->fetch_assoc();
            
            return ['is_liked' => $isLiked, 'count' => $countResult['count']];
        } catch (\Exception $e) {
            throw new ModelException("Error toggling like: " . $e->getMessage());
        }
    }

    public function isLiked($userId, $blogId) {
        try {
            $check = $this->conn->prepare("SELECT id FROM likes WHERE user_id = ? AND blog_id = ?");
            $check->bind_param("ii", $userId, $blogId);
            $check->execute();
            return $check->get_result()->num_rows > 0;
        } catch (\Exception $e) {
            return false;
        }
    }
}