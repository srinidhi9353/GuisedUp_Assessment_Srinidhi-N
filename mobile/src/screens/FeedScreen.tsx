import React, { useState, useEffect, useRef } from 'react';
import {
  StyleSheet,
  Text,
  View,
  FlatList,
  TextInput,
  TouchableOpacity,
  ActivityIndicator,
  SafeAreaView,
  StatusBar,
  Keyboard,
  Alert
} from 'react-native';
import { useInfiniteQuery, useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useAuth } from '../context/AuthContext';
import apiClient from '../api/client';
import { PostCard, PostType } from '../components/PostCard';

export const FeedScreen = () => {
  const { user, logout } = useAuth();
  const queryClient = useQueryClient();
  const [searchText, setSearchText] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [newContent, setNewContent] = useState('');
  const [newImageUrl, setNewImageUrl] = useState('');
  const [isPosting, setIsPosting] = useState(false);

  // Debounce search input
  useEffect(() => {
    const handler = setTimeout(() => {
      setDebouncedSearch(searchText);
    }, 500); // 500ms debounce delay

    return () => {
      clearTimeout(handler);
    };
  }, [searchText]);

  // 1. Fetch Infinite Feed (when search is empty)
  const fetchFeedPage = async ({ pageParam = 1 }) => {
    const response = await apiClient.get(`/feed?page=${pageParam}`);
    return response.data; // { data: PostType[], current_page, next_page, total }
  };

  const {
    data: feedData,
    fetchNextPage,
    hasNextPage,
    isFetchingNextPage,
    isLoading: isFeedLoading,
    isError: isFeedError,
    refetch: refetchFeed,
    isRefetching: isFeedRefetching
  } = useInfiniteQuery({
    queryKey: ['feed'],
    queryFn: fetchFeedPage,
    initialPageParam: 1,
    getNextPageParam: (lastPage) => lastPage.next_page ?? undefined,
    enabled: debouncedSearch === '' // Only run infinite feed when not searching
  });

  // 2. Fetch Search Results (when search is active)
  const {
    data: searchData,
    isLoading: isSearchLoading,
    isError: isSearchError,
    refetch: refetchSearch
  } = useQuery({
    queryKey: ['search', debouncedSearch],
    queryFn: async () => {
      const response = await apiClient.get(`/search?q=${encodeURIComponent(debouncedSearch)}`);
      return response.data as PostType[];
    },
    enabled: debouncedSearch !== '' // Only run search query when debounced text exists
  });

  // 3. Create Post Mutation
  const createPostMutation = useMutation({
    mutationFn: async (newPost: { content: string; image_url?: string }) => {
      const response = await apiClient.post('/posts', newPost);
      return response.data;
    },
    onSuccess: () => {
      setNewContent('');
      setNewImageUrl('');
      Keyboard.dismiss();
      // Invalidate and refetch feed
      queryClient.invalidateQueries({ queryKey: ['feed'] });
      Alert.alert('Success', 'Post created successfully!');
    },
    onError: (error: any) => {
      const message = error.response?.data?.message || 'Failed to publish post.';
      Alert.alert('Error', message);
    },
    onSettled: () => {
      setIsPosting(false);
    }
  });

  const handleCreatePost = () => {
    if (!newContent.trim()) {
      Alert.alert('Validation Error', 'Post content cannot be empty.');
      return;
    }
    setIsPosting(true);
    createPostMutation.mutate({
      content: newContent,
      image_url: newImageUrl.trim() ? newImageUrl.trim() : undefined
    });
  };

  // Log "view" interactions when posts appear on screen
  const viewabilityConfig = useRef({
    itemVisiblePercentThreshold: 50 // Trigger when 50% of the post card is visible
  });

  const onViewableItemsChanged = useRef(({ viewableItems }: any) => {
    viewableItems.forEach(async (item: any) => {
      if (item.isViewable && item.item && item.item.id) {
        try {
          // Fire-and-forget view interaction
          await apiClient.post('/interactions', {
            post_id: item.item.id,
            type: 'view'
          });
        } catch (error) {
          // Fail silently to not disrupt scroll experience
        }
      }
    });
  });

  // Extract flat list items from infinite feed data
  const feedPosts = feedData ? feedData.pages.flatMap((page) => page.data) : [];

  const handleEndReached = () => {
    if (hasNextPage && !isFetchingNextPage) {
      fetchNextPage();
    }
  };

  const renderHeader = () => (
    <View style={styles.headerWidget}>
      <Text style={styles.sectionTitle}>Share a connection</Text>
      <View style={styles.composerCard}>
        <TextInput
          style={styles.composerInput}
          placeholder="What is going on with you today?"
          placeholderTextColor="#A0AEC0"
          multiline
          numberOfLines={3}
          value={newContent}
          onChangeText={setNewContent}
        />
        <TextInput
          style={styles.imageUrlInput}
          placeholder="Optional image URL (https://...)"
          placeholderTextColor="#A0AEC0"
          value={newImageUrl}
          onChangeText={setNewImageUrl}
          autoCapitalize="none"
        />
        <View style={styles.composerFooter}>
          <TouchableOpacity
            style={styles.postButton}
            onPress={handleCreatePost}
            disabled={isPosting}
          >
            {isPosting ? (
              <ActivityIndicator size="small" color="#FFF" />
            ) : (
              <Text style={styles.postButtonText}>Post</Text>
            )}
          </TouchableOpacity>
        </View>
      </View>
      {debouncedSearch !== '' && (
        <Text style={styles.searchTitle}>
          Search results for "{debouncedSearch}"
        </Text>
      )}
    </View>
  );

  const renderFooter = () => {
    if (isFetchingNextPage) {
      return (
        <View style={styles.loaderContainer}>
          <ActivityIndicator size="small" color="#6D5DF6" />
        </View>
      );
    }
    return null;
  };

  const renderEmpty = () => {
    if (isFeedLoading || isSearchLoading) {
      return (
        <View style={styles.centerContainer}>
          <ActivityIndicator size="large" color="#6D5DF6" />
          <Text style={styles.infoText}>Loading posts...</Text>
        </View>
      );
    }

    return (
      <View style={styles.centerContainer}>
        <Text style={styles.emptyTitle}>Nothing here yet</Text>
        <Text style={styles.emptySubtitle}>
          {debouncedSearch ? 'Try adjusting your search query' : 'Be the first to post something!'}
        </Text>
      </View>
    );
  };

  return (
    <SafeAreaView style={styles.container}>
      <StatusBar barStyle="dark-content" />
      {/* Top Navigation Panel */}
      <View style={styles.topNav}>
        <View>
          <Text style={styles.navLogo}>Guised Up</Text>
          <Text style={styles.navUser}>Hello, {user?.name}</Text>
        </View>
        <TouchableOpacity style={styles.logoutButton} onPress={logout}>
          <Text style={styles.logoutButtonText}>Logout</Text>
        </TouchableOpacity>
      </View>

      {/* Search Input Widget */}
      <View style={styles.searchContainer}>
        <TextInput
          style={styles.searchInput}
          placeholder="🔍 Search feed semantically..."
          placeholderTextColor="#A0AEC0"
          value={searchText}
          onChangeText={setSearchText}
          clearButtonMode="while-editing"
        />
      </View>

      {/* Primary Posts List */}
      {isFeedError || isSearchError ? (
        <View style={styles.centerContainer}>
          <Text style={styles.errorText}>Failed to load posts.</Text>
          <TouchableOpacity style={styles.retryButton} onPress={() => debouncedSearch ? refetchSearch() : refetchFeed()}>
            <Text style={styles.retryButtonText}>Tap to Retry</Text>
          </TouchableOpacity>
        </View>
      ) : (
        <FlatList
          data={debouncedSearch === '' ? feedPosts : searchData}
          keyExtractor={(item) => item.id.toString()}
          renderItem={({ item }) => <PostCard post={item} />}
          ListHeaderComponent={renderHeader}
          ListFooterComponent={renderFooter}
          ListEmptyComponent={renderEmpty}
          contentContainerStyle={styles.listContent}
          onEndReached={debouncedSearch === '' ? handleEndReached : null}
          onEndReachedThreshold={0.5}
          refreshing={debouncedSearch === '' ? isFeedRefetching : false}
          onRefresh={debouncedSearch === '' ? refetchFeed : null}
          onViewableItemsChanged={onViewableItemsChanged.current}
          viewabilityConfig={viewabilityConfig.current}
          keyboardShouldPersistTaps="handled"
        />
      )}
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#F8F9FC', // Background
  },
  topNav: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 20,
    paddingVertical: 14,
    backgroundColor: '#FFFFFF',
    borderBottomWidth: 1,
    borderColor: '#EDF2F7',
  },
  navLogo: {
    fontSize: 20,
    fontWeight: '800',
    color: '#6D5DF6', // Primary Color
  },
  navUser: {
    fontSize: 12,
    fontWeight: '500',
    color: '#718096',
    marginTop: 2,
  },
  logoutButton: {
    paddingVertical: 6,
    paddingHorizontal: 12,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  logoutButtonText: {
    fontSize: 12,
    fontWeight: '600',
    color: '#718096',
  },
  searchContainer: {
    paddingHorizontal: 20,
    paddingVertical: 10,
    backgroundColor: '#FFFFFF',
    borderBottomWidth: 1,
    borderColor: '#EDF2F7',
  },
  searchInput: {
    backgroundColor: '#F3F4F8',
    borderRadius: 12,
    paddingHorizontal: 16,
    paddingVertical: 10,
    fontSize: 14,
    color: '#1A1A1A',
  },
  listContent: {
    padding: 16,
    flexGrow: 1,
  },
  headerWidget: {
    marginBottom: 20,
  },
  sectionTitle: {
    fontSize: 16,
    fontWeight: '700',
    color: '#1A1A1A',
    marginBottom: 10,
  },
  composerCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 16,
    shadowColor: '#1A1A1A',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.02,
    shadowRadius: 8,
    elevation: 1,
    borderWidth: 1,
    borderColor: '#F1F3F6',
  },
  composerInput: {
    fontSize: 14,
    color: '#1A1A1A',
    minHeight: 60,
    textAlignVertical: 'top',
    marginBottom: 12,
  },
  imageUrlInput: {
    borderTopWidth: 1,
    borderColor: '#EDF2F7',
    paddingVertical: 10,
    fontSize: 13,
    color: '#1A1A1A',
  },
  composerFooter: {
    flexDirection: 'row',
    justifyContent: 'flex-end',
    marginTop: 4,
  },
  postButton: {
    backgroundColor: '#6D5DF6',
    borderRadius: 8,
    paddingVertical: 8,
    paddingHorizontal: 18,
  },
  postButtonText: {
    color: '#FFFFFF',
    fontWeight: '700',
    fontSize: 13,
  },
  searchTitle: {
    fontSize: 15,
    fontWeight: '700',
    color: '#6D5DF6',
    marginTop: 18,
    marginBottom: 2,
  },
  loaderContainer: {
    paddingVertical: 16,
    alignItems: 'center',
  },
  centerContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    paddingVertical: 40,
  },
  infoText: {
    marginTop: 12,
    fontSize: 14,
    color: '#718096',
  },
  emptyTitle: {
    fontSize: 18,
    fontWeight: '700',
    color: '#2D3748',
    marginBottom: 8,
  },
  emptySubtitle: {
    fontSize: 13,
    color: '#718096',
    textAlign: 'center',
    paddingHorizontal: 32,
  },
  errorText: {
    color: '#E53E3E',
    fontWeight: '600',
    fontSize: 14,
    marginBottom: 12,
  },
  retryButton: {
    backgroundColor: '#6D5DF6',
    borderRadius: 8,
    paddingVertical: 8,
    paddingHorizontal: 16,
  },
  retryButtonText: {
    color: '#FFFFFF',
    fontWeight: '700',
    fontSize: 12,
  },
});
