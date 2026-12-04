
document.addEventListener("DOMContentLoaded", async () => {

    // =========================================
    // 1. LOAD CHAT COMPONENT
    // =========================================

    const chatContainer = document.getElementById("chat-box");

    if (!chatContainer) return;

    try {
        const response = await fetch("../components/chat-box.html");

        if (!response.ok) {
            throw new Error("Chat component could not be loaded.");
        }

        chatContainer.innerHTML = await response.text();

    } catch (error) {
        console.error("Chat Component Error:", error);
        return;
    }


    // =========================================
    // 2. LOAD CHAT CSS
    // =========================================

    if (!document.querySelector("#chat-box-styles")) {

        const stylesheet = document.createElement("link");

        stylesheet.id = "chat-box-styles";
        stylesheet.rel = "stylesheet";
        stylesheet.href = "../css/chat-box.css";

        document.head.appendChild(stylesheet);
    }


    // =========================================
    // 3. GET HTML ELEMENTS
    // =========================================

    const floatingButton = document.getElementById("chatFloatingButton");
    const notificationBadge = document.getElementById("chatNotificationBadge");

    const chatWindow = document.getElementById("chatWindow");
    const closeButton = document.getElementById("chatCloseButton");

    const chatListView = document.getElementById("chatListView");
    const individualChatView = document.getElementById("individualChatView");

    const backButton = document.getElementById("chatBackButton");

    const moreButton = document.getElementById("chatMoreButton");
    const optionsMenu = document.getElementById("chatOptionsMenu");

    const blockButton = document.getElementById("chatBlockButton");
    const blockButtonText = document.getElementById("chatBlockButtonText");
    const blockIcon = document.getElementById("chatBlockIcon");

    const blockNotice = document.getElementById("chatBlockNotice");
    const blockNoticeText = document.getElementById("chatBlockNoticeText");

    const chatInputArea = document.getElementById("chatInputArea");

    const conversationList = document.getElementById("chatConversationList");
    const searchInput = document.getElementById("chatSearchInput");

    const chatDonorImage = document.getElementById("chatDonorImage");
    const chatDonorName = document.getElementById("chatDonorName");
    const chatDonorStatus = document.getElementById("chatDonorStatus");

    const messageArea = document.getElementById("chatMessageArea");

    const messageInput = document.getElementById("chatMessageInput");
    const sendButton = document.getElementById("chatSendButton");


    // =========================================
    // 4. CHECK REQUIRED ELEMENTS
    // =========================================

    if (
        !floatingButton ||
        !chatWindow ||
        !closeButton ||
        !chatListView ||
        !individualChatView ||
        !backButton ||
        !moreButton ||
        !optionsMenu ||
        !blockButton ||
        !conversationList ||
        !searchInput ||
        !chatDonorImage ||
        !chatDonorName ||
        !messageArea ||
        !messageInput ||
        !sendButton
    ) {
        console.error("Some chat HTML elements are missing.");
        return;
    }


    // =========================================
    // 5. GLOBAL VARIABLES
    // =========================================

    let conversations = [];
    let currentConversation = null;

    let currentMessagesSignature = "";

    let isSendingMessage = false;
    let isUpdatingBlock = false;

    let messagePollingInterval = null;
    let notificationPollingInterval = null;

    window.currentConversationId = null;
    window.currentChatUserId = null;


    // =========================================
    // 6. ESCAPE HTML
    // =========================================

    function escapeHTML(value) {

        return String(value ?? "").replace(/[&<>"']/g, character => {

            const replacements = {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            };

            return replacements[character];
        });
    }


    // =========================================
    // 7. CHECK BOOLEAN VALUES
    // =========================================

    function isTrue(value) {

        return (
            value === true ||
            value === 1 ||
            value === "1"
        );
    }


    // =========================================
    // 8. DONOR IMAGE PATH
    // =========================================

    function getDonorImagePath(imagePath) {

        if (!imagePath) {
            return "../images/default-profile.png";
        }

        imagePath = String(imagePath).replace(/\\/g, "/");

        if (
            imagePath.startsWith("http://") ||
            imagePath.startsWith("https://")
        ) {
            return imagePath;
        }

        if (imagePath.startsWith("/")) {
            return imagePath;
        }

        imagePath = imagePath.replace(/^(\.\.\/)+/, "");

        return "../" + imagePath;
    }


    // =========================================
    // 9. FORMAT MESSAGE TIME
    // =========================================

    function formatMessageTime(dateValue) {

        if (!dateValue) return "";

        const date = new Date(
            String(dateValue).replace(" ", "T")
        );

        if (isNaN(date.getTime())) return "";

        const today = new Date();

        if (date.toDateString() === today.toDateString()) {

            return date.toLocaleTimeString([], {
                hour: "2-digit",
                minute: "2-digit"
            });
        }

        return date.toLocaleDateString([], {
            day: "2-digit",
            month: "short"
        });
    }


    // =========================================
    // 10. APPLY BLOCK STATUS TO CHAT
    // =========================================

    function applyBlockStatus(conversation) {

        if (!conversation) return;

        const blockedByMe = isTrue(conversation.blocked_by_me);
        const blockedMe = isTrue(conversation.blocked_me);

        const isBlocked = blockedByMe || blockedMe;

        if (chatDonorStatus) {

            if (blockedByMe) {
                chatDonorStatus.textContent = "You blocked this user";
            } else if (blockedMe) {
                chatDonorStatus.textContent = "Blocked you";
            } else {
                chatDonorStatus.textContent = "Registered Donor";
            }
        }

        if (chatInputArea) {
            chatInputArea.hidden = isBlocked;
        }

        if (blockNotice) {

            blockNotice.hidden = !isBlocked;

            if (blockedByMe) {

                blockNoticeText.textContent =
                    "You blocked this user. Unblock them to send messages again.";

            } else if (blockedMe) {

                blockNoticeText.textContent =
                    "This user has blocked you. You cannot send messages.";
            }
        }

        if (blockedByMe) {

            blockButton.hidden = false;
            blockButtonText.textContent = "Unblock user";
            blockIcon.className = "fa-solid fa-unlock";

        } else if (blockedMe) {

            blockButton.hidden = true;

        } else {

            blockButton.hidden = false;
            blockButtonText.textContent = "Block user";
            blockIcon.className = "fa-solid fa-ban";
        }

        sendButton.disabled = isBlocked || isSendingMessage;
        messageInput.disabled = isBlocked;

        if (blockedByMe) {

            messageInput.placeholder = "Unblock this user to send messages";

        } else if (blockedMe) {

            messageInput.placeholder = "You cannot message this user";

        } else {

            messageInput.placeholder = "Type a message...";
        }
    }


    // =========================================
    // 11. UPDATE FLOATING NOTIFICATION BADGE
    // =========================================

    function updateNotificationBadgeFromConversations(list) {

        if (!notificationBadge) return;

        const totalUnread = (list || []).reduce((total, conversation) => {

            return total + Number(conversation.unread_count || 0);

        }, 0);

        if (totalUnread > 0) {

            notificationBadge.textContent =
                totalUnread > 99 ? "99+" : totalUnread;

            notificationBadge.hidden = false;

        } else {

            notificationBadge.textContent = "";
            notificationBadge.hidden = true;
        }
    }


    // =========================================
    // 12. FETCH LATEST NOTIFICATION COUNT
    // =========================================

    async function updateNotificationBadge() {

        if (!notificationBadge) return;

        try {

            const response = await fetch(
                "../php/chat/get_conversations.php"
            );

            if (!response.ok) return;

            const data = await response.json();

            if (!data.success) return;

            const latestConversations = data.conversations || [];

            updateNotificationBadgeFromConversations(
                latestConversations
            );

            conversations = latestConversations;

            if (window.currentConversationId) {

                const latestConversation = conversations.find(item => {

                    return String(item.conversation_id) ===
                        String(window.currentConversationId);

                });

                if (latestConversation) {

                    currentConversation = latestConversation;

                    applyBlockStatus(currentConversation);
                }
            }

            if (
                chatWindow.classList.contains("active") &&
                individualChatView.hidden
            ) {

                const searchValue = searchInput.value.trim().toLowerCase();

                const filtered = conversations.filter(conversation => {

                    return String(
                        conversation.other_user_name || ""
                    ).toLowerCase().includes(searchValue);

                });

                renderConversations(filtered);
            }

        } catch (error) {

            console.error("Notification update error:", error);
        }
    }


    // =========================================
    // 13. RENDER CONVERSATION LIST
    // =========================================

    function renderConversations(list) {

        if (!list || list.length === 0) {

            conversationList.innerHTML = `
                <div class="chat-empty-state">
                    <i class="fa-regular fa-comments"></i>
                    <h4>No conversations yet</h4>
                    <p>
                        Contact a registered donor through Find Donor
                        to start chatting.
                    </p>
                </div>
            `;

            return;
        }

        conversationList.innerHTML = list.map(conversation => {

            const image = getDonorImagePath(
                conversation.profile_image
            );

            const lastMessage = conversation.last_message ||
                "Start a conversation";

            const unread = Number(conversation.unread_count || 0);

            return `
                <button
                    type="button"
                    class="chat-conversation-item"
                    data-conversation-id="${escapeHTML(conversation.conversation_id)}"
                >

                    <img
                        src="${escapeHTML(image)}"
                        alt=""
                        class="chat-list-profile-image"
                        onerror="this.onerror=null;this.src='../images/default-profile.png';"
                    >

                    <div class="chat-list-conversation-info">

                        <div class="chat-list-top-row">
                            <h4>
                                ${escapeHTML(conversation.other_user_name)}
                            </h4>

                            <span class="chat-list-time">
                                ${escapeHTML(
                                    formatMessageTime(conversation.last_message_time)
                                )}
                            </span>
                        </div>

                        <div class="chat-list-bottom-row">

                            <p>${escapeHTML(lastMessage)}</p>

                            ${
                                unread > 0
                                    ? `<span class="chat-unread-badge">${unread}</span>`
                                    : ""
                            }

                        </div>

                    </div>

                </button>
            `;

        }).join("");
    }


    // =========================================
    // 14. LOAD CONVERSATIONS
    // =========================================

    async function loadConversations() {

        conversationList.innerHTML = `
            <div class="chat-loading">
                <i class="fa-solid fa-spinner fa-spin"></i>
                <p>Loading conversations...</p>
            </div>
        `;

        try {

            const response = await fetch(
                "../php/chat/get_conversations.php"
            );

            const data = await response.json();

            if (response.status === 401) {
                window.location.href = "../html/login.html";
                return;
            }

            if (!response.ok || !data.success) {
                throw new Error(
                    data.message || "Unable to load conversations."
                );
            }

            conversations = data.conversations || [];

            renderConversations(conversations);

            updateNotificationBadgeFromConversations(conversations);

        } catch (error) {

            console.error("Chat loading error:", error);

            conversationList.innerHTML = `
                <div class="chat-empty-state">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <h4>Unable to load chats</h4>
                    <p>Please try again later.</p>
                </div>
            `;
        }
    }


    // =========================================
    // 15. RENDER MESSAGES
    // =========================================

    function renderMessages(messages, currentUserId) {

        if (!messages || messages.length === 0) {

            currentMessagesSignature = "";

            messageArea.innerHTML = `
                <div class="chat-start-message">
                    <i class="fa-regular fa-comments"></i>
                    <p>No messages yet. Start the conversation!</p>
                </div>
            `;

            return;
        }

        const wasNearBottom =
            messageArea.scrollHeight -
            messageArea.scrollTop -
            messageArea.clientHeight < 100;

        const messagesHTML = messages.map(message => {

            const isMine =
                Number(message.sender_id) === Number(currentUserId);

            return `
                <div class="chat-message-row ${isMine ? "sent" : "received"}">

                    <div class="chat-message-bubble">

                        <p>${escapeHTML(message.message_text)}</p>

                        <span class="chat-message-time">

                            ${escapeHTML(formatMessageTime(message.sent_at))}

                            ${
                                isMine
                                    ? (
                                        Number(message.is_read) === 1
                                            ? " ✓✓"
                                            : " ✓"
                                    )
                                    : ""
                            }

                        </span>

                    </div>

                </div>
            `;

        }).join("");

        const newSignature = messages.map(message =>
            `${message.message_id}:${message.is_read}`
        ).join("|");

        if (newSignature === currentMessagesSignature) {
            return;
        }

        currentMessagesSignature = newSignature;

        messageArea.innerHTML = messagesHTML;

        if (wasNearBottom) {

            messageArea.scrollTop = messageArea.scrollHeight;

        }
    }


    // =========================================
    // 16. LOAD MESSAGES FROM DATABASE
    // =========================================

    async function loadMessages() {

        const conversationId = window.currentConversationId;

        if (!conversationId) return;

        try {

            const response = await fetch(
                `../php/chat/get_messages.php?conversation_id=${encodeURIComponent(conversationId)}`
            );

            const data = await response.json();

            if (response.status === 401) {
                window.location.href = "../html/login.html";
                return;
            }

            if (!response.ok || !data.success) {
                throw new Error(
                    data.message || "Unable to load messages."
                );
            }

            renderMessages(
                data.messages || [],
                data.current_user_id
            );

            await updateNotificationBadge();

        } catch (error) {

            console.error("Load messages error:", error);
        }
    }


    // =========================================
    // 17. SEND MESSAGE
    // =========================================

    async function sendMessage() {

        if (isSendingMessage) return;

        const conversationId = window.currentConversationId;

        const messageText = messageInput.value.trim();

        if (!conversationId) {
            alert("Please open a conversation first.");
            return;
        }

        if (!messageText) return;

        if (
            currentConversation &&
            (
                isTrue(currentConversation.blocked_by_me) ||
                isTrue(currentConversation.blocked_me)
            )
        ) {

            alert("You cannot send messages in this conversation.");

            return;
        }

        isSendingMessage = true;

        sendButton.disabled = true;

        try {

            const response = await fetch(
                "../php/chat/send_message.php",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    body: JSON.stringify({
                        conversation_id: conversationId,
                        message_text: messageText
                    })
                }
            );

            const data = await response.json();

            if (response.status === 401) {
                window.location.href = "../html/login.html";
                return;
            }

            if (!response.ok || !data.success) {

                if (data.blocked) {
                    await updateNotificationBadge();
                }

                throw new Error(
                    data.message || "Unable to send message."
                );
            }

            messageInput.value = "";

            currentMessagesSignature = "";

            await loadMessages();

            await updateNotificationBadge();

        } catch (error) {

            console.error("Send message error:", error);

            alert(error.message || "Unable to send message. Please try again.");

        } finally {

            isSendingMessage = false;

            applyBlockStatus(currentConversation);

            messageInput.focus();
        }
    }


    // =========================================
    // 18. START MESSAGE POLLING
    // =========================================

    function startMessagePolling() {

        stopMessagePolling();

        messagePollingInterval = setInterval(() => {

            if (
                chatWindow.classList.contains("active") &&
                !individualChatView.hidden &&
                window.currentConversationId
            ) {
                loadMessages();
            }

        }, 3000);
    }


    // =========================================
    // 19. STOP MESSAGE POLLING
    // =========================================

    function stopMessagePolling() {

        if (messagePollingInterval !== null) {

            clearInterval(messagePollingInterval);

            messagePollingInterval = null;
        }
    }


    // =========================================
    // 20. START NOTIFICATION POLLING
    // =========================================

    function startNotificationPolling() {

        if (notificationPollingInterval !== null) {
            clearInterval(notificationPollingInterval);
        }

        notificationPollingInterval = setInterval(() => {

            updateNotificationBadge();

        }, 3000);
    }


    // =========================================
    // 21. OPEN EXISTING CONVERSATION
    // =========================================

    async function openConversation(conversation) {

        chatListView.style.display = "none";

        individualChatView.hidden = false;

        currentConversation = conversation;

        chatDonorName.textContent =
            conversation.other_user_name;

        chatDonorImage.src = getDonorImagePath(
            conversation.profile_image
        );

        chatDonorImage.onerror = function() {
            this.onerror = null;
            this.src = "../images/default-profile.png";
        };

        window.currentConversationId =
            conversation.conversation_id;

        window.currentChatUserId =
            conversation.other_user_id;

        currentMessagesSignature = "";

        messageArea.innerHTML = `
            <div class="chat-loading">
                <i class="fa-solid fa-spinner fa-spin"></i>
                <p>Loading messages...</p>
            </div>
        `;

        optionsMenu.hidden = true;

        applyBlockStatus(currentConversation);

        await loadMessages();

        startMessagePolling();

        if (
            !isTrue(currentConversation.blocked_by_me) &&
            !isTrue(currentConversation.blocked_me)
        ) {
            messageInput.focus();
        }
    }


    // =========================================
    // 22. OPEN / CLOSE CHAT WINDOW
    // =========================================

    floatingButton.addEventListener("click", () => {

        chatWindow.classList.toggle("active");

        if (chatWindow.classList.contains("active")) {

            loadConversations();

        } else {

            stopMessagePolling();
        }
    });


    // Close the chat window
    closeButton.addEventListener("click", () => {

        chatWindow.classList.remove("active");

        stopMessagePolling();
    });


    // =========================================
    // 23. BACK TO CONVERSATION LIST
    // =========================================

    backButton.addEventListener("click", () => {

        individualChatView.hidden = true;

        chatListView.style.display = "flex";

        optionsMenu.hidden = true;

        window.currentConversationId = null;

        window.currentChatUserId = null;

        currentConversation = null;

        currentMessagesSignature = "";

        stopMessagePolling();

        loadConversations();
    });


    // =========================================
    // 24. SEARCH CONVERSATIONS
    // =========================================

    searchInput.addEventListener("input", () => {

        const searchValue = searchInput.value.trim().toLowerCase();

        const filteredConversations = conversations.filter(
            conversation => {

                return String(
                    conversation.other_user_name || ""
                ).toLowerCase().includes(searchValue);

            }
        );

        renderConversations(filteredConversations);
    });


    // =========================================
    // 25. CLICK EXISTING CONVERSATION
    // =========================================

    conversationList.addEventListener("click", event => {

        const conversationButton = event.target.closest(
            ".chat-conversation-item"
        );

        if (!conversationButton) return;

        const conversationId =
            conversationButton.dataset.conversationId;

        const conversation = conversations.find(item => {

            return String(item.conversation_id) ===
                String(conversationId);

        });

        if (conversation) {
            openConversation(conversation);
        }
    });


    // =========================================
    // 26. SEND BUTTON CLICK
    // =========================================

    sendButton.addEventListener("click", sendMessage);


    // =========================================
    // 27. SEND MESSAGE USING ENTER
    // =========================================

    messageInput.addEventListener("keydown", event => {

        if (event.key === "Enter" && !event.shiftKey) {

            event.preventDefault();

            sendMessage();
        }
    });


    // =========================================
    // 28. MORE OPTIONS MENU
    // =========================================

    moreButton.addEventListener("click", () => {

        optionsMenu.hidden = !optionsMenu.hidden;
    });


    // =========================================
    // 29. BLOCK / UNBLOCK USER
    // =========================================

    blockButton.addEventListener("click", async () => {

        if (isUpdatingBlock) return;

        if (!window.currentChatUserId) {
            alert("Unable to identify this user.");
            return;
        }

        const blockedByMe = isTrue(
            currentConversation?.blocked_by_me
        );

        const action = blockedByMe ? "unblock" : "block";

        const confirmationMessage = blockedByMe
            ? "Are you sure you want to unblock this user?"
            : "Are you sure you want to block this user?";

        if (!confirm(confirmationMessage)) {
            return;
        }

        isUpdatingBlock = true;

        blockButton.disabled = true;

        try {

            const response = await fetch(
                "../php/chat/block_user.php",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    body: JSON.stringify({
                        other_user_id: window.currentChatUserId,
                        action: action
                    })
                }
            );

            const data = await response.json();

            if (response.status === 401) {
                window.location.href = "../html/login.html";
                return;
            }

            if (!response.ok || !data.success) {

                throw new Error(
                    data.message || "Unable to update block status."
                );
            }

            optionsMenu.hidden = true;

            await updateNotificationBadge();

            if (currentConversation) {

                const updatedConversation = conversations.find(item => {

                    return String(item.conversation_id) ===
                        String(window.currentConversationId);

                });

                if (updatedConversation) {

                    currentConversation = updatedConversation;

                } else {

                    currentConversation.blocked_by_me =
                        action === "block" ? 1 : 0;

                    currentConversation.blocked_me =
                        currentConversation.blocked_me || 0;
                }
            }

            applyBlockStatus(currentConversation);

            alert(
                action === "block"
                    ? "User blocked successfully."
                    : "User unblocked successfully."
            );

        } catch (error) {

            console.error("Block / Unblock error:", error);

            alert(
                error.message || "Unable to update block status."
            );

        } finally {

            isUpdatingBlock = false;

            blockButton.disabled = false;
        }
    });


    // =========================================
    // 30. OPEN DONOR CHAT FROM ANY DONOR PAGE
    // =========================================

    window.openDonorChat = async function(donorId) {

        if (!donorId) {
            alert("Unable to identify this donor.");
            return;
        }

        try {

            const response = await fetch(
                "../php/chat/start_conversation.php",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    body: JSON.stringify({
                        donor_id: donorId
                    })
                }
            );

            const data = await response.json();

            if (response.status === 401) {

                window.location.href = "../html/login.html";

                return;
            }

            if (!response.ok || !data.success) {

                alert(data.message || "Unable to open chat.");

                return;
            }

            chatWindow.classList.add("active");

            chatListView.style.display = "none";

            individualChatView.hidden = false;

            chatDonorName.textContent =
                data.other_user_name;

            chatDonorImage.src = getDonorImagePath(
                data.profile_image
            );

            chatDonorImage.onerror = function() {
                this.onerror = null;
                this.src = "../images/default-profile.png";
            };

            window.currentConversationId =
                data.conversation_id;

            window.currentChatUserId =
                data.other_user_id;

            currentMessagesSignature = "";

            currentConversation = {
                conversation_id: data.conversation_id,
                other_user_id: data.other_user_id,
                other_user_name: data.other_user_name,
                profile_image: data.profile_image,
                blocked_by_me: 0,
                blocked_me: 0
            };

            // Fetch actual block status from conversation list
            const conversationsResponse = await fetch(
                "../php/chat/get_conversations.php"
            );

            const conversationsData =
                await conversationsResponse.json();

            if (
                conversationsResponse.ok &&
                conversationsData.success
            ) {

                conversations = conversationsData.conversations || [];

                const matchingConversation = conversations.find(item => {

                    return String(item.conversation_id) ===
                        String(data.conversation_id);

                });

                if (matchingConversation) {
                    currentConversation = matchingConversation;
                }

                updateNotificationBadgeFromConversations(conversations);
            }

            messageArea.innerHTML = `
                <div class="chat-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <p>Loading messages...</p>
                </div>
            `;

            optionsMenu.hidden = true;

            applyBlockStatus(currentConversation);

            await loadMessages();

            startMessagePolling();

            if (
                !isTrue(currentConversation.blocked_by_me) &&
                !isTrue(currentConversation.blocked_me)
            ) {
                messageInput.focus();
            }

        } catch (error) {

            console.error("Start conversation error:", error);

            alert(
                "Something went wrong while opening the chat."
            );
        }
    };


    // =========================================
    // 31. INITIAL NOTIFICATION CHECK
    // =========================================

    updateNotificationBadge();

    startNotificationPolling();

});
