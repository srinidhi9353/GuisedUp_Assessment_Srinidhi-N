import React, { useState } from 'react';
import { StyleSheet, Text, View, Image, TouchableOpacity, ActivityIndicator } from 'react-native';
import apiClient from '../api/client';

export interface PostType {
  id: number;
  user_id: number;
  content: string;
  image_url: string | null;
  authenticity_score: number;
  created_at: string;
  author_name?: string;
  author_email?: string;
  ranking_score?: number;
  relationship_depth?: number;
  semantic_similarity?: number;
  recency_score?: number;
}

interface PostCardProps {
  post: PostType;
}

// Simple time-ago formatter
const formatTimeAgo = (dateString: string): string => {
  try {
    const now = new Date();
    const past = new Date(dateString);
    const diffMs = now.getTime() - past.getTime();
    if (isNaN(diffMs) || diffMs < 0) return 'Just now';

    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMins / 60);
    const diffDays = Math.floor(diffHours / 24);

    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    if (diffHours < 24) return `${diffHours}h ago`;
    return `${diffDays}d ago`;
  } catch (error) {
    return 'Recently';
  }
};

export const PostCard: React.FC<PostCardProps> = ({ post }) => {
  const [reacted, setReacted] = useState(false);
  const [loading, setLoading] = useState(false);
  const [reactionsCount, setReactionsCount] = useState(0); // Optional count booster

  const handleReact = async () => {
    if (loading) return;
    setLoading(true);
    try {
      await apiClient.post('/interactions', {
        post_id: post.id,
        type: 'reaction'
      });
      setReacted(!reacted);
      setReactionsCount(prev => reacted ? prev - 1 : prev + 1);
    } catch (error) {
      console.error('Failed to register reaction interaction', error);
    } finally {
      setLoading(false);
    }
  };

  const authorName = post.author_name || `User #${post.user_id}`;
  const avatarLetter = authorName.charAt(0).toUpperCase();

  // Color coding authenticity
  const authColor = post.authenticity_score > 0.7 
    ? '#48BB78' // Green
    : post.authenticity_score > 0.4 
      ? '#ECC94B' // Yellow
      : '#F56565'; // Red

  return (
    <View style={styles.card}>
      {/* Post Header */}
      <View style={styles.header}>
        <View style={styles.avatar}>
          <Text style={styles.avatarText}>{avatarLetter}</Text>
        </View>
        <View style={styles.headerInfo}>
          <Text style={styles.username}>{authorName}</Text>
          <Text style={styles.timeAgo}>{formatTimeAgo(post.created_at)}</Text>
        </View>
        {/* Score Badges */}
        <View style={styles.badgeContainer}>
          <View style={[styles.badge, { backgroundColor: authColor + '15' }]}>
            <Text style={[styles.badgeText, { color: authColor }]}>
              {Math.round(post.authenticity_score * 100)}% Real
            </Text>
          </View>
          {post.ranking_score !== undefined && (
            <View style={[styles.badge, styles.rankBadge]}>
              <Text style={[styles.badgeText, styles.rankBadgeText]}>
                Rank: {post.ranking_score.toFixed(2)}
              </Text>
            </View>
          )}
        </View>
      </View>

      {/* Post Content */}
      <Text style={styles.postText}>{post.content}</Text>

      {/* Post Image Preview */}
      {post.image_url ? (
        <Image 
          source={{ uri: post.image_url }} 
          style={styles.postImage} 
          resizeMode="cover" 
        />
      ) : null}

      {/* Interaction Footer */}
      <View style={styles.footer}>
        <TouchableOpacity 
          style={[styles.reactButton, reacted && styles.reactedButton]} 
          onPress={handleReact}
          disabled={loading}
        >
          {loading ? (
            <ActivityIndicator size="small" color={reacted ? '#FFF' : '#6D5DF6'} />
          ) : (
            <Text style={[styles.reactButtonText, reacted && styles.reactedButtonText]}>
              {reacted ? '❤️ Reacted' : '💜 React'} {reactionsCount > 0 ? `(${reactionsCount})` : ''}
            </Text>
          )}
        </TouchableOpacity>
      </View>
    </View>
  );
};

const styles = StyleSheet.create({
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16, // Rounded Card
    padding: 18,
    marginBottom: 16,
    shadowColor: '#1A1A1A',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.04,
    shadowRadius: 12,
    elevation: 2,
    borderWidth: 1,
    borderColor: '#F1F3F6',
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 12,
  },
  avatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: '#8B7CFF', // Secondary Color
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 12,
  },
  avatarText: {
    color: '#FFFFFF',
    fontWeight: '700',
    fontSize: 18,
  },
  headerInfo: {
    flex: 1,
  },
  username: {
    fontSize: 16,
    fontWeight: '700',
    color: '#1A1A1A',
  },
  timeAgo: {
    fontSize: 12,
    color: '#718096',
    marginTop: 2,
  },
  badgeContainer: {
    alignItems: 'flex-end',
  },
  badge: {
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 8,
    marginBottom: 4,
  },
  badgeText: {
    fontSize: 11,
    fontWeight: '700',
  },
  rankBadge: {
    backgroundColor: '#6D5DF615',
  },
  rankBadgeText: {
    color: '#6D5DF6',
  },
  postText: {
    fontSize: 15,
    color: '#2D3748',
    lineHeight: 22,
    marginBottom: 12,
  },
  postImage: {
    width: '100%',
    height: 200,
    borderRadius: 12,
    marginBottom: 12,
    backgroundColor: '#EDF2F7',
  },
  footer: {
    borderTopWidth: 1,
    borderTopColor: '#EDF2F7',
    paddingTop: 12,
    flexDirection: 'row',
  },
  reactButton: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#F7FAFC',
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 10,
    paddingVertical: 8,
    paddingHorizontal: 16,
  },
  reactedButton: {
    backgroundColor: '#6D5DF6',
    borderColor: '#6D5DF6',
  },
  reactButtonText: {
    color: '#6D5DF6',
    fontWeight: '600',
    fontSize: 13,
  },
  reactedButtonText: {
    color: '#FFFFFF',
  },
});
