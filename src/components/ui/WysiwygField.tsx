import React, { useState, useEffect } from "react";
import { EditorState, ContentState, convertFromHTML } from "draft-js";
import { Editor } from "react-draft-wysiwyg";
import { stateToHTML } from "draft-js-export-html";
import "react-draft-wysiwyg/dist/react-draft-wysiwyg.css";

interface WysiwygFieldProps {
  value?: string;
  onChange: (value: string) => void;
  placeholder?: string;
  toolbar?: any;
  minHeight?: number;
}

const WysiwygField: React.FC<WysiwygFieldProps> = ({ value = "", onChange, placeholder = "Enter text...", toolbar, minHeight = 200 }) => {
  const [editorState, setEditorState] = useState<EditorState>(() => {
    if (value) {
      const blocksFromHTML = convertFromHTML(value);
      const contentState = ContentState.createFromBlockArray(blocksFromHTML.contentBlocks, blocksFromHTML.entityMap);
      return EditorState.createWithContent(contentState);
    }
    return EditorState.createEmpty();
  });

  useEffect(() => {
    // Only update if the value prop changes and is different from current content
    if (value) {
      const currentContent = stateToHTML(editorState.getCurrentContent());
      if (currentContent !== value) {
        const blocksFromHTML = convertFromHTML(value);
        const contentState = ContentState.createFromBlockArray(blocksFromHTML.contentBlocks, blocksFromHTML.entityMap);
        setEditorState(EditorState.createWithContent(contentState));
      }
    }
  }, [value]);

  const handleEditorStateChange = (newEditorState: EditorState) => {
    setEditorState(newEditorState);
    const contentState = newEditorState.getCurrentContent();
    const html = stateToHTML(contentState);
    onChange(html);
  };

  const defaultToolbar = {
    options: ["inline", "blockType", "fontSize", "list", "textAlign", "colorPicker", "link", "emoji", "image", "history"],
    inline: {
      options: ["bold", "italic", "underline", "strikethrough", "monospace"],
    },
    blockType: {
      inDropdown: true,
      options: ["Normal", "H1", "H2", "H3", "H4", "H5", "H6", "Blockquote", "Code"],
    },
    fontSize: {
      options: [8, 9, 10, 11, 12, 14, 16, 18, 24, 30, 36, 48],
    },
    list: {
      options: ["unordered", "ordered"],
    },
    textAlign: {
      options: ["left", "center", "right", "justify"],
    },
    link: {
      options: ["link", "unlink"],
    },
  };

  return (
    <div className="wysiwyg-field border border-gray-300 rounded-md bg-white shadow-sm">
      <Editor
        editorState={editorState}
        onEditorStateChange={handleEditorStateChange}
        toolbar={toolbar || defaultToolbar}
        placeholder={placeholder}
        editorClassName="px-4 py-2"
        wrapperClassName="wysiwyg-wrapper"
        toolbarClassName="border-b border-gray-200 bg-gray-50"
        editorStyle={{ minHeight: `${minHeight}px` }}
      />
    </div>
  );
};

export default WysiwygField;
