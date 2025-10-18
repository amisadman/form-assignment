let editId = null;
const API_URL = "data.php?api=1";
function formatDateTime(created_at) {
  const date = new Date(created_at);

  const formattedDate = date.toLocaleDateString("en-US", {
    month: "short", // Oct
    day: "2-digit", // 18
    year: "numeric", // 2025
  });

  const formattedTime = date.toLocaleTimeString([], {
    hour: "2-digit",
    minute: "2-digit",
    hour12: true, // AM/PM
  });

  return `${formattedDate} • ${formattedTime}`;
}
// Fetch Data
async function fetchData() {
  const res = await fetch("data.php?api=1");
  const json = await res.json();
  const messagesDiv = document.getElementById("messages");
  messagesDiv.innerHTML = "";

  if (json.status === "success") {
    json.data.forEach((item) => {
      messagesDiv.innerHTML += `
        <div class="bg-gray-800 p-4 rounded-md shadow-md border border-gray-700">
          <div class="flex justify-between items-center mb-2">
            <strong class="text-gray-200">${item.name}</strong>
            <em class="text-sm text-gray-400">${formatDateTime(
              item.created_at
            )}</em>
          </div>
          <p class="text-gray-300 mb-2">${item.message}</p>
          <div class="flex space-x-2">
            <button onclick="openModal(${item.id}, '${
        item.name
      }', '${item.message.replace(/'/g, "\\'")}')"
                    class="bg-cyan-600 hover:bg-cyan-700 text-white px-3 py-1 rounded transition duration-200">
              <i class="fa-solid fa-pen mr-1"></i>Edit
            </button>
            <button onclick="deleteData(${item.id})"
                    class="bg-red-800 hover:bg-red-900 text-white px-3 py-1 rounded transition duration-200">
              <i class="fa-solid fa-trash mr-1"></i>Delete
            </button>
          </div>
        </div>`;
    });
  }
}

// Add New Data
document.getElementById("dataForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);

  const res = await fetch(API_URL, { method: "POST", body: formData });
  const json = await res.json();

  if (json.status === "success") {
    e.target.reset();
    fetchData();
  } else {
    alert(json.message || "Submission failed.");
  }
});

// Open Modal
window.openModal = (id, name, message) => {
  editId = id;
  document.getElementById("editName").value = name;
  document.getElementById("editMessage").value = message;
  document.getElementById("editModal").showModal();
};

// Close Modal
window.closeModal = () => {
  editId = null;
  document.getElementById("editModal").close();
};

// Update Data
document.getElementById("editForm").addEventListener("submit", async (e) => {
  e.preventDefault();

  const formData = new FormData();
  formData.append("id", editId);
  formData.append("name", document.getElementById("editName").value);
  formData.append("message", document.getElementById("editMessage").value);

  const res = await fetch(`${API_URL}&action=update`, {
    method: "POST",
    body: formData,
  });
  const json = await res.json();

  if (json.status === "success") {
    closeModal();
    fetchData();
  } else {
    alert(json.message || "Update failed.");
  }
});

// Delete Data
window.deleteData = async (id) => {
  if (!confirm("Are you sure you want to delete this message?")) return;

  const res = await fetch(`${API_URL}&action=delete&id=${id}`, {
    method: "POST",
  });
  const json = await res.json();

  if (json.status === "success") fetchData();
  else alert(json.message || "Delete failed.");
};

// Initial Load
fetchData();
