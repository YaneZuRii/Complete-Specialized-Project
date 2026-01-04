import React from 'react'
import './Rules.css'

export const Rules: React.FC = () => {
  return (
    <div className="rules-page">
      <div className="rules-container">
        <h1>Quy Định</h1>
        <div className="rules-content">
          <img 
            src="/img/rules.png" 
            alt="Quy định của cửa hàng" 
            className="rules-image"
          />
        </div>
      </div>
    </div>
  )
}

export default Rules
