<?php
require_once(__DIR__ . "/../../dbmanager.php");
require_once(__DIR__. "/../../config.php");

if (isset($_COOKIE["javasession"])){
    // Initialize cURL
    $ch = curl_init();
    // Target server
    $url = API_SERVER . "/check-session";
    curl_setopt($ch, CURLOPT_URL, $url);
    // Set timeout
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    // Enable POST
    curl_setopt($ch, CURLOPT_POST, true);
    // Request data
    $data = ["session" => $_COOKIE["javasession"]];
    // Convert to JSON
    $jsonData = json_encode($data);
    // -- Set request options --
    // Return response as a string
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Prepare POST
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
    // Set the header with apropriate content type and leangth
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($jsonData) 
    ]);
    // Execute POST
    $response = curl_exec($ch);
    // Get the HTTP code
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // Error check
    if ($response === false || $httpCode != 200) {
        header("Location:/logout/");
        exit();
    } else {
        $msg = "It worked! " . $response;
    }
    // Initialize the DB manager
    if (isset($_COOKIE["email"]) && isset($_COOKIE["password"])){
        $db = new DBmanager($_COOKIE["email"], $_COOKIE["password"]);
        if (($_COOKIE["email"] != "admin@tekknat.com" && $_COOKIE["email"] != "johan.lukas@hotmail.com") || !$db->login()){
            header("Location:/logout/");
            exit();
        } 
    } else {
        header("Location:/logout/");
        exit();
    }
    

} else {
    header("Location:/login/");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/reset.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <title>File manager</title>
    <script type="module" src="/home/admin/js/upmanager.js"></script>
    <script type="module" src="/home/admin/js/docmanager.js"></script>
</head>
<body>
    <div id="tooltip"></div>
    <div id="transScreen"></div>
    <div id="grayScreen">
        <div id="miniExplorer" style="display:none;">
            <button class="createBtn" id="createFolderBtnMini"></button>
            <input id="filename" type="text" value="index" style="width: 150px;"><span id="extention"></span><br>
            <input id="newFolder" type="hidden" style="width: 150px;">
            <div id="pathContainerMini"><p id="pathMini"></p></div>
            <div id="optionsContainerMini"></div>
            <div id="newFolderOptionsMini">
                <input id="folderNameMini" type="text" style="width: 200px;">
                <button id="createNewFolderMini" class="btn check"></button>
            </div>
            <div id="displayContainerMini" style="display: none;"></div>
            <div id="filesContainerMini"></div>
            <div class="cancelContainer">
                <div id="uploadBtnContainerMini"></div>
                <button class="btn cancel" id="cancel"></button>
            </div>
        </div>
        <div id="uploadContainer" class="grayWindow">
            <div id="dropzone">
            Drag files or folders here
            </div>
            <div id="droppedFiles"></div>
            <input type="file" id="uploadInputFile" style="display:none;">
            <input type="file" id="bufferInput" style="display: none;">
            <progress id="uploadProgress" value="0" max="100" style="width: 100%; display: none;"></progress>
            <div class="spaceBetween">
                <button id="uploadBtn" class="btn check"></button>
                <button class="btn cancel" id="cancelUpload"></button>
            </div>
        </div>
        <div id="textInputContainer" style="display: none;">
            <input id="textInput" type="text">
        </div>
    </div>
    <div id="loadImage" style="width: 50%;margin:0 auto;display:none;">
      <img src="img/muppet-load.gif" alt="muppet load image">
    </div>
    <header><h1>File manager</h1></header>
    <div id="container">
        <main id="main-content">
            <div id="upload-container">
                <div id="createButtons">
                    <button class="createBtn popUp" id="createFileBtn"><span class="description">New File</span></button>
                    <button class="createBtn popUp" id="createFolderBtn"><span class="description">New Folder</span></button>
                    <button class="createBtn popUp" id="uploadSomeBtn"><span class="description">Upload</span></button>
                    <button class="createBtn popUp"><span class="description">New Blog</span><a href="/blog/" target="_blank">📓</a></button>
                </div>
                <div id="newFileOptions" class="newOptions" style="display: none;">
                    <input type="text" id="newFilename" class="textInput" value="filename">
                    <select name="extention" id="extentionSelect" class="btn">
                        <option value="html" selected>HTML</option>
                        <option value="css">CSS</option>
                        <option value="js">JavaScript</option>
                        <option value="php">PHP</option>
                    </select><br>
                    <button id="create" class="btn check"></button>
                    <button id="cancelFile" class="btn cancel"></button>
                </div>
                <div id="newFolderOptions" class="newOptions" style="display: none;">
                    <input id="folderName" class="textInput" type="text" style="width: 200px;">
                    <button id="createNewFolder" class="btn check"></button>
                </div>
                <div id="optionsContainer"></div>
                <div id="displayContainer"></div>
            </div>
            <div id="explorer">
                <div id="pathContainer"><span><?php echo $db->domain; ?>/</span><p id="path"></p></div>
                <div id="tabContainer"><div id="explorerTab" class="tab filesTab current"><span>Explorer</span><span>x</span></div></div>
                <div id="filesContainer"></div>
                <div id="editor"></div>
                <div id="exLoad"> <img src="img/load.gif" alt="load image"></div>
            </div>
        </main>
    </div>
    
    <footer><p>&copy;Norlund J. Lukas</p></footer>
    <!-- Ace Editor JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.9/ace.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.6/ext-language_tools.min.js"></script>
    <script type="module">
        import DM from '/home/admin/js/docmanager.js';
        import * as UpManager from "/home/admin/js/upmanager.js";

        sessionStorage.setItem("domain", "<?php echo $db->domain;?>");
        const dm = new DM();

        const uploadInputFile = document.getElementById("uploadInputFile");
        const bufferInput = document.getElementById("bufferInput");

        const grayScreen = document.getElementById('grayScreen');
        const miniExplorer = document.getElementById('miniExplorer');
        const loadImage = document.getElementById("loadImage");

        const uploadContainer = document.getElementById("uploadContainer");
        const droppedFiles = document.getElementById("droppedFiles");
        const droppZone = document.getElementById("dropzone");

        const createFile = document.getElementById("createFileBtn");

        dm.flexContainer();
        dm.fileBurgerMenu();
        dm.getFiles();
        
        const textInput = document.getElementById("textInput");
        const nameInput = document.getElementById("newFilename");
        const folderInput = document.getElementById("folderName");
        const fileNameInput = document.getElementById("filename");
        textInput.addEventListener("input", () => {validateFileName(textInput.value, textInput);});
        nameInput.addEventListener("input", () => {validateFileName(nameInput.value, nameInput);});
        folderInput.addEventListener("input", () => {validateFileName(folderInput.value, folderInput);})
        fileNameInput.addEventListener("input", () => {validateFileName(fileNameInput.value, fileNameInput);});

        function validateFileName(filename, element){
            if (!UpManager.isValidFileName(filename, true)){
                console.log("invalid text: ");
                console.log(element);
                element.style.color = "red";
            } else {
                element.style.color = "";
            }
        }
        document.getElementById("uploadSomeBtn").addEventListener("click", () => {
            grayScreen.style.display = "block";
            uploadContainer.style.display = "block";
        });
        document.getElementById("cancelUpload").addEventListener("click", () => {
            droppedFiles.innerHTML = "";
            uploadInputFile.value = null;
            uploadContainer.style.display = "none";
            grayScreen.style.display = "none";
        });
        document.getElementById("uploadBtn").addEventListener("click", async () => {
            const files = document.getElementById("filesContainer");
            files.innerHTML = "";

            const currentPath = document.getElementById("path");
            let path;
            if (currentPath) path = currentPath.textContent;
            else path = "";

            const folder = await UpManager.uploadFile(uploadInputFile, path);
            if (currentPath) {
                dm.getFiles(currentPath.textContent);
                console.log("Sending: ", currentPath.textContent);
            }
            else dm.getFiles();
            droppedFiles.innerHTML = "";
            uploadInputFile.value = null;
            uploadContainer.style.display = "none";
            grayScreen.style.display = "none";
        });
        droppZone.addEventListener("click", () =>{
            document.getElementById("bufferInput").click();
        });
        bufferInput.addEventListener("change", () => {
            const combinedFiles = Array.from(
                uploadInputFile.files
            ).concat(
                Array.from(bufferInput.files)
            );
            const final = new DataTransfer();
            for (const file of combinedFiles) final.items.add(file);
            uploadInputFile.files = final.files;
            console.log("Current files: ", uploadInputFile.files);
            droppedFiles.innerHTML = "";
            for (let file of combinedFiles) {
                const p = document.createElement("p");
                if (file.relativePath != null) {
                    p.innerHTML = file.relativePath;
                } else {
                    p.innerHTML = file.name;
                }
                droppedFiles.append(p);
            }
        });
        // Put this in place of your current drop handler
        droppZone.addEventListener('drop', async (e) => {
            e.preventDefault();

            // 1) Prefer FileList (most direct, same as input.files)
            const dt = e.dataTransfer;
            let files = [];

            if (dt && dt.items && dt.items.length) {
                // Snapshot items immediately (do not use the live list later)
                const items = Array.from(dt.items);

                for (const item of items) {
                    // 2) Universal: try getAsFile() first (works in most cases)
                    if (typeof item.webkitGetAsEntry === 'function') {
                        const entry = item.webkitGetAsEntry();
                        if (entry){
                            if (entry.isDirectory) {
                                // It's a folder - read it recursively
                                const entryFiles = await readEntriesRecursively(entry);
                                files.push(...entryFiles);
                            } else if (entry.isFile) {
                                // It's a file - wrap in Promise
                                const file = await new Promise((resolve, reject) => {
                                    entry.file(resolve, reject);
                                });
                                files.push(file);
                            }
                            continue;
                        }
                    }
                    if (typeof item.getAsFile === 'function') {
                        const f = item.getAsFile();
                        if (f) {
                            files.push(f);
                        }
                    }
                }
            } else if (dt && dt.files && dt.files.length) {
                files = Array.from(dt.files).filter(f => f.size > 0 || f.type);
            }

            console.log('Dropped files:', files); // should be File[] like input.files
            

            // 4) Turn files[] into a FileList and assign to your hidden file input
            if (files.length) {
                let existingFiles = Array.from(uploadInputFile.files);
                let combinedFiles = existingFiles.concat(files);

                const final = new DataTransfer();
                for (const f of combinedFiles) final.items.add(f);

                uploadInputFile.files = final.files;

                console.log("Current files: ", uploadInputFile.files);

                droppedFiles.innerHTML = "";
            for (let file of uploadInputFile.files) {
                const p = document.createElement("p");
                if (file.relativePath != null){
                    p.innerHTML = file.relativePath;
                } else {
                    p.innerHTML = file.name;
                }
                droppedFiles.append(p);
            }

                // Call your existing upload function that expects an input element:
                //uploadFiles(document.getElementById('uploadInputFolder').files);
            } else {
                console.log('No files found in drop (source might be URL/text).');
            }
        });

        // Helper: recursively read DirectoryEntry/FileEntry (Chrome)
        function readEntriesRecursively(entry) {
            return new Promise((resolve, reject) => {
                if (entry.isFile) {
                entry.file(file => {
                    // set relativePath if you want folder structure (entry.fullPath)
                    file.relativePath = (entry.fullPath || entry.name).replace(/^\//,'');
                    resolve([file]);
                }, reject);
                } else if (entry.isDirectory) {
                const reader = entry.createReader();
                const files = [];
                const readBatch = () => {
                    reader.readEntries(async (entries) => {
                    if (!entries || entries.length === 0) {
                        resolve(files);
                        return;
                    }
                    // process entries sequentially to preserve memory
                    for (const ent of entries) {
                        // await recursive call to preserve order
                        // but we wrap in Promise since readEntries uses callback
                        // use synchronous push via await
                        // this code uses recursion; adapt if you want parallelism
                        // NB: entry may be FileEntry or DirectoryEntry
                        const subFiles = await readEntriesRecursively(ent);
                        files.push(...subFiles);
                    }
                    readBatch();
                    }, reject);
                };
                readBatch();
                } else {
                resolve([]);
                }
            });
        }
        droppZone.addEventListener('dragover', e => e.preventDefault());

        document.getElementById("cancel").addEventListener("click", ()=> {
            const uploadBtn = document.getElementById("uploadBtnMini");
            if (uploadBtn) uploadBtn.remove();
            miniExplorer.style.display = "none";
            grayScreen.style.display = "none";
        });
        createFile.addEventListener("click", ()=>{
            if (document.getElementById("newFileOptions").style.display == "block") {
                document.getElementById("newFileOptions").style.display = "none";
            } else {
                document.getElementById("newFileOptions").style.display = "block";
                createFileFunc();
            }
        });
        document.getElementById("cancelFile").addEventListener("click", ()=> {
            document.getElementById("newFileOptions").style.display = "none";
        });
        document.getElementById("createFolderBtn").addEventListener("click", ()=> {
            //const options = document.getElementById("newFolderOptions");
            //if (options.style.display == "none") options.style.display = "block";
            //else options.style.display = "none";
            grayScreen.style.display = "block";
            dm.showCreateFolderContainer();
        });
        document.getElementById("createNewFolder").addEventListener("click", async ()=> {
            const folderName = document.getElementById("folderName");
            const path = document.getElementById("path");
            if (path) {
                await UpManager.createFolder(path.textContent + folderName.value);
                await dm.getFiles(path.textContent);
            }
            else {
                await UpManager.createFolder(folderName.value);
                await dm.getFiles("");
            }
            document.getElementById("newFolderOptions").style.display = "none";
        });
        document.getElementById("createFolderBtnMini").addEventListener("click", ()=> {
            const options = document.getElementById("newFolderOptionsMini");
            if (options.style.display == "none") options.style.display = "block";
            else options.style.display = "none";
        });
        document.getElementById("createNewFolderMini").addEventListener("click", async ()=> {
            const folderName = document.getElementById("folderNameMini");
            const path = document.getElementById("pathMini");
            console.log("new path: " + path.textContent + folderName.value);
            
            if (path) {
                await UpManager.createFolder(path.textContent + folderName.value);
                await dm.getFilesMini(path.textContent);
            }
            else {
                await UpManager.createFolder(folderName.value);
                await dm.getFilesMini("");
            }
            document.getElementById("newFolderOptionsMini").style.display = "none";
        });
        document.getElementById("explorerTab").addEventListener("click", () => {
            // Show the "create buttons"
            document.getElementById("createButtons").style.display = "flex";
            // Hide the editor
            document.getElementById("editor").style.display = "none";
            // Highlight the explorer tab and opress the other tabs
            if (!document.getElementById("explorerTab").classList.contains("current")){
                const tabs = document.querySelectorAll(".tab");
                tabs.forEach(tab => {
                    tab.classList.remove("current");
                });
                document.getElementById("explorerTab").classList.add("current");
                // Show the explorer
                document.getElementById("filesContainer").style.display = "flex";
            }
            // Empty the optioinscontainer
            document.getElementById("optionsContainer").innerHTML = "";
            // Create a back button
            const currentPath = document.getElementById("path").innerHTML;
            if (currentPath && !currentPath == "") {
                const backBtn = document.createElement("btn");
                backBtn.innerHTML = "↑";
                backBtn.className = "btn";
                // Generate the parent path
                const slice = currentPath.split("/");
                let previousPath = "";
                for (let i = 0; i < slice.length - 2; i++) {
                    previousPath = previousPath + slice[i] + "/";
                }
                // Add an eventlistener to the back button
                backBtn.addEventListener("click", async () => {
                    // Show loading screen
                    document.getElementById("exLoad").style.display = "block";
                    // Load the content from the parent folder
                    await dm.getFiles(previousPath);
                    // Hide loading screen
                    document.getElementById("exLoad").style.display = "none";
                    // Update the current path
                    document.getElementById("path").innerHTML = previousPath;
                });
                // Append the back button to the options container
                document.getElementById("optionsContainer").append(backBtn);
            }
        });
        
        function createFileFunc() {
            document.getElementById("create").addEventListener("click", ()=> {
                const filename = document.createElement("h2");
                const name = document.getElementById("newFilename").value;
                // Empty the display container
                document.getElementById("displayContainer").innerHTML = "";
                // Append the file name to the display container
                document.getElementById("displayContainer").append(filename);
                const backBtn = dm.editorBackButton();
                const extention = document.getElementById("extentionSelect").value;
                filename.innerHTML = name + "." + extention;
                document.getElementById("newFileOptions").style.display = "none";
                dm.createFile(name + "." + extention, extention);
                document.getElementById("optionsContainer").append(backBtn);
            });
        }

        const tooltip = document.getElementById("tooltip");

        document.addEventListener("mouseover", (e) => {
            if (!window.matchMedia("(max-width: 900px)").matches) {
                const popUp = e.target.closest(".popUp");
                if (!popUp) return;

                const desc = popUp.querySelector(".description");
                if (!desc) return;

                tooltip.textContent = desc.textContent;
                tooltip.style.display = "block";
            }
            document.addEventListener("mousemove", (e) => {
            if (tooltip.style.display !== "block") return;

            tooltip.style.left = e.clientX + 12 + "px";
            tooltip.style.top  = e.clientY + 12 + "px";
            });
        });

            

        document.addEventListener("mouseout", (e) => {
            if (e.target.closest(".popUp")) {
                tooltip.style.display = "none";
            }
        });
    </script>
</body>
</html>
